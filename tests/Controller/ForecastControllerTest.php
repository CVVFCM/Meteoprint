<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Bridge\OpenMeteo\OpenMeteoClient;
use App\Entity\Forecast;
use App\Entity\Spot;
use App\Entity\SpotType;
use App\ValueObject\ForecastSlot;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ForecastControllerTest extends WebTestCase
{
    public function testMissFetchesSynchronouslyAndRendersCacheablePage(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Forecast::class)->execute();

        // One OpenMeteo response per missing day (today, then tomorrow).
        static::getContainer()->set(OpenMeteoClient::class, new OpenMeteoClient(new MockHttpClient([
            $this->openMeteoResponse(new \DateTimeImmutable('today')),
            $this->openMeteoResponse(new \DateTimeImmutable('tomorrow')),
        ], 'https://api.open-meteo.com')));

        $crawler = $client->request('GET', '/forecast/48.85/2.35');

        self::assertResponseIsSuccessful();
        // The fetch happened during the request: page is complete and cacheable.
        self::assertCount(2, $crawler->filter('.day'));
        self::assertCount(0, $crawler->filter('.day__loading'));
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('public', $cacheControl);
        self::assertGreaterThan(0, $client->getResponse()->getMaxAge());
        $weatherLabels = array_map(
            $this->normalizeText(...),
            $crawler->filter('.slot__weather-label')->each(static fn ($node): string => $node->text()),
        );
        self::assertContains('Plutot degage', $weatherLabels);
        self::assertContains('Pluie moderee', $weatherLabels);
        self::assertStringContainsString('Meteoprint', trim($crawler->filter('title')->text()));
        self::assertNotSame('', (string) $crawler->filter('meta[name="description"]')->attr('content'));
        self::assertSame('noindex,follow', (string) $crawler->filter('meta[name="robots"]')->attr('content'));
        self::assertCount(0, $crawler->filter('link[rel="canonical"]'));
        self::assertCount(0, $crawler->filter('meta[property="og:url"]'));
        // Coordinate pages have no saved spot — nothing to star.
        self::assertCount(0, $crawler->filter('.forecast__favorite'));
    }

    public function testOpenMeteoFailureRendersStormErrorPage(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Forecast::class)->execute();

        static::getContainer()->set(OpenMeteoClient::class, new OpenMeteoClient(new MockHttpClient(
            static fn (): MockResponse => throw new TransportException('Connection timed out'),
            'https://api.open-meteo.com',
        )));

        $crawler = $client->request('GET', '/forecast/48.85/2.35');

        // Dedicated storm page: 503 (crawlers retry later), never cached, reload link.
        self::assertResponseStatusCodeSame(503);
        self::assertSame('60', $client->getResponse()->headers->get('Retry-After'));
        self::assertCount(1, $crawler->filter('.weather-error'));
        self::assertCount(1, $crawler->filter('.weather-error__art .wi-part--bolt'));
        self::assertCount(1, $crawler->filter('a.weather-error__retry'));
        self::assertSame('noindex,follow', (string) $crawler->filter('meta[name="robots"]')->attr('content'));
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringNotContainsString('public', $cacheControl);
        self::assertStringNotContainsString('max-age', $cacheControl);
    }

    public function testFreshForecastsRenderCacheableWithoutFetching(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Forecast::class)->execute();

        // Any HTTP call would fail loudly: fresh rows must be served straight from the DB.
        static::getContainer()->set(OpenMeteoClient::class, new OpenMeteoClient(new MockHttpClient(
            static fn (): MockResponse => throw new TransportException('unexpected OpenMeteo call'),
            'https://api.open-meteo.com',
        )));

        $position = new Geo(48.85, 2.35);
        $generatedAt = new \DateTimeImmutable('now');
        $repository = static::getContainer()->get(\App\Repository\ForecastRepository::class);

        $repository->save(Forecast::create($position, new \DateTimeImmutable('today'), $this->slots(), $generatedAt));
        $repository->save(Forecast::create($position, new \DateTimeImmutable('tomorrow'), $this->slots(), $generatedAt));

        $crawler = $client->request('GET', '/forecast/48.85/2.35');

        self::assertResponseIsSuccessful();
        // Fully fresh → static, cacheable page with a public TTL.
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('public', $cacheControl);
        self::assertGreaterThan(0, $client->getResponse()->getMaxAge());
        self::assertCount(0, $crawler->filter('.day__loading'));
        $weatherLabels = array_map(
            $this->normalizeText(...),
            $crawler->filter('.slot__weather-label')->each(static fn ($node): string => $node->text()),
        );
        self::assertContains('Plutot degage', $weatherLabels);
        self::assertContains('Pluie moderee', $weatherLabels);
        // The daily page must never reference the hourly portrait print stylesheet.
        self::assertCount(0, $crawler->filter('link[rel="stylesheet"][href*="forecast-hours"]'));
    }

    public function testSlugRouteRendersSpotNameAndReusesRoundedForecastCoordinates(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Forecast::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = static::getContainer()->get(\App\Repository\ForecastRepository::class);
        $position = new Geo(48.86, 2.35);
        $generatedAt = new \DateTimeImmutable('now');
        $repository->save(Forecast::create($position, new \DateTimeImmutable('today'), $this->slots(), $generatedAt));
        $repository->save(Forecast::create($position, new \DateTimeImmutable('tomorrow'), $this->slots(), $generatedAt));

        $em->persist(Spot::create('CNHS', 'cnhs', new Geo(48.8566, 2.3522), SpotType::FFV_CLUB, postcode: '75004'));
        $em->flush();

        $crawler = $client->request('GET', '/forecast/cnhs');

        self::assertResponseIsSuccessful();
        self::assertSame('CNHS', trim($crawler->filter('.forecast__spot')->text()));
        // Fully fresh forecast → static, cacheable page with a public TTL.
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('public', $cacheControl);
        self::assertGreaterThan(0, $client->getResponse()->getMaxAge());
        self::assertStringContainsString('CNHS', trim($crawler->filter('title')->text()));
        self::assertStringContainsString('Meteoprint', trim($crawler->filter('title')->text()));
        self::assertStringContainsString('CNHS', (string) $crawler->filter('meta[name="description"]')->attr('content'));
        self::assertSame('index,follow', (string) $crawler->filter('meta[name="robots"]')->attr('content'));
        self::assertSame('http://localhost/forecast/cnhs', (string) $crawler->filter('link[rel="canonical"]')->attr('href'));
        self::assertSame('http://localhost/forecast/cnhs', (string) $crawler->filter('meta[property="og:url"]')->attr('content'));
        self::assertStringContainsString('CNHS', (string) $crawler->filter('meta[property="og:title"]')->attr('content'));
        self::assertStringContainsString('Meteoprint', (string) $crawler->filter('meta[property="og:title"]')->attr('content'));
        self::assertSame('/spots/departement/75', (string) $crawler->filter('.forecast__directory')->attr('href'));
        // Print is the product: every canonical bulletin carries the button.
        self::assertCount(1, $crawler->filter('button.forecast__print[data-controller="print"][data-action="print#open"]'));
        // Star button: identical for every visitor (page is shared-cached) — never pre-pressed.
        $star = $crawler->filter('.forecast__favorite');
        self::assertCount(1, $star);
        self::assertSame('false', $star->attr('aria-pressed'));
        self::assertCount(0, $crawler->filter('.day__loading'));
        $weatherLabels = array_map(
            $this->normalizeText(...),
            $crawler->filter('.slot__weather-label')->each(static fn ($node): string => $node->text()),
        );
        self::assertContains('Plutot degage', $weatherLabels);
        self::assertContains('Pluie moderee', $weatherLabels);
    }

    public function testUnknownSpotSlugIsRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/forecast/unknown-spot');

        self::assertResponseStatusCodeSame(404);
    }

    public function testNonNumericCoordinatesAreRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/forecast/paris/london');

        self::assertResponseStatusCodeSame(404);
    }

    public function testMoreThanTwoDecimalsIsRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/forecast/48.853/2.35');

        self::assertResponseStatusCodeSame(404);
    }

    private function openMeteoResponse(\DateTimeImmutable $day): MockResponse
    {
        return new MockResponse(
            json_encode($this->forecastBody($day->format('Y-m-d')), \JSON_THROW_ON_ERROR),
            ['response_headers' => ['content-type' => 'application/json']],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function forecastBody(string $date): array
    {
        $times = $codes = $isDay = $temperatures = $windSpeeds = $windDirections = $windGusts = [];
        for ($hour = 0; $hour < 24; ++$hour) {
            $times[] = \sprintf('%sT%02d:00', $date, $hour);
            $codes[] = match ($hour) {
                9 => 1,
                12 => 63,
                default => 0,
            };
            $isDay[] = $hour >= 7 && $hour < 23 ? 1 : 0;
            $temperatures[] = 10 + $hour * 0.1;
            $windSpeeds[] = 5 + $hour;
            $windDirections[] = ($hour * 10) % 360;
            $windGusts[] = 14 + $hour;
        }

        return [
            'latitude' => 48.85,
            'longitude' => 2.35,
            'hourly' => [
                'time' => $times,
                'weather_code' => $codes,
                'is_day' => $isDay,
                'temperature_2m' => $temperatures,
                'wind_speed_10m' => $windSpeeds,
                'wind_direction_10m' => $windDirections,
                'wind_gusts_10m' => $windGusts,
            ],
        ];
    }

    /**
     * @return list<ForecastSlot>
     */
    private function slots(): array
    {
        return [
            new ForecastSlot(
                hour: 9,
                weatherCode: 1,
                temperature: 15.0,
                windSpeed: 12.0,
                windDirection: 90,
                windGust: 18.0,
            ),
            new ForecastSlot(
                hour: 12,
                weatherCode: 63,
                temperature: 17.0,
                windSpeed: 14.0,
                windDirection: 120,
                windGust: 22.0,
            ),
        ];
    }

    private function normalizeText(string $text): string
    {
        return str_replace(
            ['é', 'è', 'ê', 'à', 'ù', 'ô', 'î', 'ï', "\u{00A0}"],
            ['e', 'e', 'e', 'a', 'u', 'o', 'i', 'i', ' '],
            trim($text),
        );
    }
}
