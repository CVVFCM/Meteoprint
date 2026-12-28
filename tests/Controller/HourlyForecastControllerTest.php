<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Bridge\OpenMeteo\OpenMeteoClient;
use App\Entity\HourlyForecast;
use App\Entity\Spot;
use App\Entity\SpotType;
use App\Repository\HourlyForecastRepository;
use App\ValueObject\ForecastSlot;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class HourlyForecastControllerTest extends WebTestCase
{
    public function testMissFetchesSynchronouslyAndRendersCacheablePage(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        static::getContainer()->set(OpenMeteoClient::class, new OpenMeteoClient(new MockHttpClient(
            [$this->openMeteoResponse(new \DateTimeImmutable('today'))],
            'https://api.open-meteo.com',
        )));

        $crawler = $client->request('GET', '/forecast/48.85/2.35/hours');

        self::assertResponseIsSuccessful();
        // The fetch happened during the request: page is complete and cacheable.
        self::assertCount(1, $crawler->filter('.hours'));
        self::assertCount(0, $crawler->filter('.day__loading'));
        self::assertCount(15, $crawler->filter('.hour'));
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('public', $cacheControl);
        self::assertGreaterThan(0, $client->getResponse()->getMaxAge());
        self::assertStringContainsString('Meteoprint', trim($crawler->filter('title')->text()));
        self::assertSame('noindex,follow', (string) $crawler->filter('meta[name="robots"]')->attr('content'));
        self::assertCount(0, $crawler->filter('link[rel="canonical"]'));
    }

    public function testOpenMeteoFailureRendersStormErrorPage(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        static::getContainer()->set(OpenMeteoClient::class, new OpenMeteoClient(new MockHttpClient(
            static fn (): MockResponse => throw new TransportException('Connection timed out'),
            'https://api.open-meteo.com',
        )));

        $crawler = $client->request('GET', '/forecast/48.85/2.35/hours');

        // Dedicated storm page: 503 (crawlers retry later), never cached, reload link.
        self::assertResponseStatusCodeSame(503);
        self::assertSame('60', $client->getResponse()->headers->get('Retry-After'));
        self::assertCount(1, $crawler->filter('.weather-error'));
        self::assertCount(1, $crawler->filter('a.weather-error__retry'));
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringNotContainsString('public', $cacheControl);
        self::assertStringNotContainsString('max-age', $cacheControl);
    }

    public function testFreshHourlyForecastRendersFifteenRowsAndIsCacheable(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        $position = new Geo(48.85, 2.35);
        $repository = static::getContainer()->get(HourlyForecastRepository::class);
        $repository->save(HourlyForecast::create($position, new \DateTimeImmutable('today'), $this->slots(), new \DateTimeImmutable('now')));

        $crawler = $client->request('GET', '/forecast/48.85/2.35/hours');

        self::assertResponseIsSuccessful();
        // Fully fresh → static, cacheable page with a public TTL.
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('public', $cacheControl);
        self::assertGreaterThan(0, $client->getResponse()->getMaxAge());
        self::assertCount(0, $crawler->filter('.day__loading'));
        self::assertCount(15, $crawler->filter('.hour'));
        // The portrait print stylesheet must be Turbo-tracked as dynamic, or Turbo Drive
        // keeps it in <head> after in-app navigation and the daily page prints portrait.
        $hoursStylesheet = $crawler->filter('link[rel="stylesheet"][href*="forecast-hours"]');
        self::assertCount(1, $hoursStylesheet);
        self::assertSame('dynamic', $hoursStylesheet->attr('data-turbo-track'));
        $times = array_map(
            static fn (string $text): string => trim($text),
            $crawler->filter('.hour__when')->each(static fn ($node): string => $node->text()),
        );
        self::assertSame(
            array_map(static fn (int $hour): string => \sprintf('%02d:00', $hour), range(6, 20)),
            $times,
        );
        $weatherLabels = array_map(
            $this->normalizeText(...),
            $crawler->filter('.hour__weather-label')->each(static fn ($node): string => $node->text()),
        );
        self::assertContains('Plutot degage', $weatherLabels);
        // Link back to the daily view, position-addressed.
        self::assertSame('/forecast/48.85/2.35', (string) $crawler->filter('.forecast__view-switch')->attr('href'));
    }

    public function testSlugRouteRendersSpotNameCanonicalAndAmphtml(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = static::getContainer()->get(HourlyForecastRepository::class);
        $position = new Geo(48.86, 2.35);
        $repository->save(HourlyForecast::create($position, new \DateTimeImmutable('today'), $this->slots(), new \DateTimeImmutable('now')));

        $em->persist(Spot::create('CNHS', 'cnhs', new Geo(48.8566, 2.3522), SpotType::FFV_CLUB, postcode: '75004'));
        $em->flush();

        $crawler = $client->request('GET', '/forecast/cnhs/hours');

        self::assertResponseIsSuccessful();
        self::assertSame('CNHS', trim($crawler->filter('.forecast__spot')->text()));
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('public', $cacheControl);
        self::assertGreaterThan(0, $client->getResponse()->getMaxAge());
        self::assertStringContainsString('CNHS', trim($crawler->filter('title')->text()));
        self::assertSame('index,follow', (string) $crawler->filter('meta[name="robots"]')->attr('content'));
        self::assertSame('http://localhost/forecast/cnhs/hours', (string) $crawler->filter('link[rel="canonical"]')->attr('href'));
        self::assertSame('http://localhost/forecast/cnhs/hours.amp', (string) $crawler->filter('link[rel="amphtml"]')->attr('href'));
        self::assertCount(15, $crawler->filter('.hour'));
        // Link back to the daily spot view.
        self::assertSame('/forecast/cnhs', (string) $crawler->filter('.forecast__view-switch')->attr('href'));
        // Star button: identical for every visitor (page is shared-cached) — never pre-pressed.
        // Print is the product: every canonical bulletin carries the button.
        self::assertCount(1, $crawler->filter('button.forecast__print[data-controller="print"][data-action="print#open"]'));
        $star = $crawler->filter('.forecast__favorite');
        self::assertCount(1, $star);
        self::assertSame('false', $star->attr('aria-pressed'));
        self::assertSame('cnhs', $star->attr('data-favorite-button-slug-value'));
    }

    public function testDailyPageLinksToHourlyView(): void
    {
        $client = static::createClient();

        // The daily page fetches synchronously on a miss — mock both day responses.
        static::getContainer()->set(OpenMeteoClient::class, new OpenMeteoClient(new MockHttpClient([
            $this->openMeteoResponse(new \DateTimeImmutable('today')),
            $this->openMeteoResponse(new \DateTimeImmutable('tomorrow')),
        ], 'https://api.open-meteo.com')));

        $crawler = $client->request('GET', '/forecast/48.85/2.35');

        self::assertResponseIsSuccessful();
        self::assertSame('/forecast/48.85/2.35/hours', (string) $crawler->filter('.forecast__view-switch')->attr('href'));
    }

    public function testAmpMissFetchesSynchronouslyAndRenders(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();
        $em->persist(Spot::create('CNHS', 'cnhs', new Geo(48.8566, 2.3522), SpotType::FFV_CLUB, postcode: '75004'));
        $em->flush();

        static::getContainer()->set(OpenMeteoClient::class, new OpenMeteoClient(new MockHttpClient(
            [$this->openMeteoResponse(new \DateTimeImmutable('today'))],
            'https://api.open-meteo.com',
        )));

        $crawler = $client->request('GET', '/forecast/cnhs/hours.amp');

        // No redirect anymore: the fetch happens during the request, AMP renders complete.
        self::assertResponseIsSuccessful();
        self::assertCount(15, $crawler->filter('.hour'));
    }

    public function testAmpRendersFreshForecast(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = static::getContainer()->get(HourlyForecastRepository::class);
        $repository->save(HourlyForecast::create(new Geo(48.86, 2.35), new \DateTimeImmutable('today'), $this->slots(), new \DateTimeImmutable('now')));

        $em->persist(Spot::create('CNHS', 'cnhs', new Geo(48.8566, 2.3522), SpotType::FFV_CLUB, postcode: '75004'));
        $em->flush();

        $crawler = $client->request('GET', '/forecast/cnhs/hours.amp');

        self::assertResponseIsSuccessful();
        self::assertCount(15, $crawler->filter('.hour'));
        // No custom JS on AMP — the favorite button is not rendered there.
        self::assertCount(0, $crawler->filter('.forecast__favorite'));
        // AMP forbids inline styles: the wind arrow snaps to a bucket class instead.
        self::assertGreaterThan(0, $crawler->filter('[class*="slot__arrow--dir-"]')->count());
        self::assertCount(0, $crawler->filter('[style]'));
        self::assertSame('http://localhost/forecast/cnhs/hours', (string) $crawler->filter('link[rel="canonical"]')->attr('href'));
        // The hourly stylesheet rides along inside the single <style amp-custom>.
        self::assertStringContainsString('a4 portrait', (string) $client->getResponse()->getContent());
        // AMP rejects the whole page above 75,000 bytes of custom CSS. This is the heaviest one.
        self::assertLessThan(75_000, \strlen($crawler->filter('style[amp-custom]')->text(null, false)));
        // The print button needs custom JS: canonical pages only.
        self::assertCount(0, $crawler->filter('.forecast__print'));
    }

    public function testUnknownSpotSlugIsRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/forecast/unknown-spot/hours');

        self::assertResponseStatusCodeSame(404);
    }

    public function testMoreThanTwoDecimalsIsRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/forecast/48.853/2.35/hours');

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
            $codes[] = 9 === $hour ? 1 : 0;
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

    private function normalizeText(string $text): string
    {
        return str_replace(
            ['é', 'è', 'ê', 'à', 'ù', 'ô', 'î', 'ï', "\u{00A0}"],
            ['e', 'e', 'e', 'a', 'u', 'o', 'i', 'i', ' '],
            trim($text),
        );
    }
}
