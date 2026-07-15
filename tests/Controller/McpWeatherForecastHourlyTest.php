<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\HourlyForecast;
use App\Repository\HourlyForecastRepository;
use App\ValueObject\ForecastSlot;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional coverage of the `weather_forecast_hourly` MCP tool through the real /mcp
 * endpoint (JSON-RPC over streamable HTTP).
 */
final class McpWeatherForecastHourlyTest extends WebTestCase
{
    public function testToolIsDiscoverableAndReturnsHourlyForecast(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        // Seed a fresh hourly forecast so the call is a pure cache hit (no Open-Meteo traffic).
        $position = new Geo(48.86, 2.35);
        $repository = static::getContainer()->get(HourlyForecastRepository::class);
        $repository->save(HourlyForecast::create($position, new \DateTimeImmutable('today'), $this->slots(), new \DateTimeImmutable('now')));

        $sessionId = $this->initializeSession($client);

        // tools/list: the tool is discoverable with a bounded lat/lng input schema.
        $tools = $this->rpc($client, $sessionId, ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list']);
        /** @var array{tools?: list<array{name: string, inputSchema: array{required: list<string>, properties: array<string, array{minimum?: int, maximum?: int}>}}>} $listResult */
        $listResult = $tools['result'] ?? [];
        $toolList = $listResult['tools'] ?? [];
        $tool = null;
        foreach ($toolList as $candidate) {
            if ('weather_forecast_hourly' === $candidate['name']) {
                $tool = $candidate;
            }
        }
        self::assertNotNull($tool, 'weather_forecast_hourly is listed');
        self::assertSame(['latitude', 'longitude'], $tool['inputSchema']['required']);
        self::assertSame(-90, $tool['inputSchema']['properties']['latitude']['minimum'] ?? null);
        self::assertSame(90, $tool['inputSchema']['properties']['latitude']['maximum'] ?? null);

        // tools/call: plain-JSON structured content, rounded coordinates, today's 15 hours.
        $call = $this->rpc($client, $sessionId, [
            'jsonrpc' => '2.0',
            'id' => 3,
            'method' => 'tools/call',
            'params' => ['name' => 'weather_forecast_hourly', 'arguments' => ['latitude' => 48.8566, 'longitude' => 2.3522]],
        ]);

        /** @var array{isError: bool, structuredContent: array{latitude: float, longitude: float, date: string, slots: list<array{hour: int, weatherCode: int, condition: string, temperature: float|int, windSpeed: float|int, windGust: float|int, windDirection: int}>}} $result */
        $result = $call['result'] ?? [];
        self::assertFalse($result['isError']);
        $content = $result['structuredContent'];
        self::assertArrayNotHasKey('@context', $content, 'tool payload is plain JSON, not JSON-LD');
        self::assertSame(48.86, $content['latitude']);
        self::assertSame(2.35, $content['longitude']);
        self::assertSame((new \DateTimeImmutable('today'))->format('Y-m-d'), $content['date']);
        self::assertCount(15, $content['slots']);
        self::assertSame(range(6, 20), array_map(static fn (array $s): int => $s['hour'], $content['slots']));

        $slot = $content['slots'][3];
        self::assertSame(9, $slot['hour']);
        self::assertSame(1, $slot['weatherCode']);
        self::assertSame('Plutôt dégagé', $slot['condition']);
        // JSON numbers lose the float/int distinction in transit — compare by value.
        self::assertEqualsWithDelta(14.5, $slot['temperature'], 0.001);
        self::assertEqualsWithDelta(14.0, $slot['windSpeed'], 0.001);
        self::assertEqualsWithDelta(23.0, $slot['windGust'], 0.001);
        self::assertSame(90, $slot['windDirection']);
    }

    public function testOutOfRangeLatitudeIsRejectedAsToolError(): void
    {
        $client = static::createClient();
        $sessionId = $this->initializeSession($client);

        $call = $this->rpc($client, $sessionId, [
            'jsonrpc' => '2.0',
            'id' => 4,
            'method' => 'tools/call',
            'params' => ['name' => 'weather_forecast_hourly', 'arguments' => ['latitude' => 200, 'longitude' => 4.6]],
        ]);

        self::assertArrayHasKey('error', $call, 'validation failure surfaces as a JSON-RPC error, not a 500');
        /** @var array{code: int, message: string} $error */
        $error = $call['error'];
        self::assertStringContainsString('latitude', $error['message']);
    }

    private function initializeSession(KernelBrowser $client): string
    {
        $response = $this->rpc($client, null, [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => new \stdClass(),
                'clientInfo' => ['name' => 'phpunit', 'version' => '1.0'],
            ],
        ]);

        self::assertArrayHasKey('result', $response);
        /** @var array{serverInfo: array{name: string}} $initResult */
        $initResult = $response['result'];
        self::assertSame('meteoprint', $initResult['serverInfo']['name']);

        $sessionId = $client->getResponse()->headers->get('mcp-session-id');
        self::assertNotNull($sessionId, 'initialize returns a session id header');

        // Complete the handshake before using the session.
        $this->rpc($client, $sessionId, ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], expectBody: false);

        return $sessionId;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function rpc(KernelBrowser $client, ?string $sessionId, array $payload, bool $expectBody = true): array
    {
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
        ];
        if (null !== $sessionId) {
            $server['HTTP_MCP_SESSION_ID'] = $sessionId;
        }

        $client->request('POST', '/mcp', server: $server, content: json_encode($payload, \JSON_THROW_ON_ERROR));

        if (!$expectBody) {
            return [];
        }

        $body = (string) $client->getResponse()->getContent();
        self::assertJson($body);

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);

        return $decoded;
    }

    /**
     * @return list<ForecastSlot>
     */
    private function slots(): array
    {
        $slots = [];
        for ($hour = 6; $hour <= 20; ++$hour) {
            $slots[] = new ForecastSlot(
                hour: $hour,
                weatherCode: 9 === $hour ? 1 : 0,
                temperature: 10.0 + $hour * 0.5,
                windSpeed: 5.0 + $hour,
                windDirection: ($hour * 10) % 360,
                windGust: 14.0 + $hour,
            );
        }

        return $slots;
    }
}
