<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Bridge\OpenMeteo\Message\FetchHourlyForecast;
use App\Entity\HourlyForecast;
use App\Entity\Spot;
use App\Entity\SpotType;
use App\Repository\HourlyForecastRepository;
use App\ValueObject\ForecastSlot;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Jwt\LcobucciFactory;
use Symfony\Component\Mercure\Jwt\TokenFactoryInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class HourlyForecastControllerTest extends WebTestCase
{
    public function testRendersLoadingStateAndDispatchesFetch(): void
    {
        $client = static::createClient();
        $hub = new HourlyTestHub('hourly-cursor-1');
        static::getContainer()->set(HubInterface::class, $hub);

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        $crawler = $client->request('GET', '/forecast/48.85/2.35/hours');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('turbo-mercure-stream-source'));
        self::assertCount(1, $crawler->filter('.hours'));
        self::assertCount(1, $crawler->filter('.day__loading'));
        self::assertSame(
            'https://localhost/.well-known/mercure?topic=forecast%2Fhourly%2F48.85%2F2.35&lastEventID=hourly-cursor-1&Last-Event-ID=hourly-cursor-1',
            (string) $crawler->filter('turbo-mercure-stream-source')->attr('src'),
        );
        self::assertStringContainsString('Meteoprint', trim($crawler->filter('title')->text()));
        self::assertSame('noindex,follow', (string) $crawler->filter('meta[name="robots"]')->attr('content'));
        self::assertCount(0, $crawler->filter('link[rel="canonical"]'));
        // While live the page is not cacheable.
        self::assertNull($client->getResponse()->headers->getCacheControlDirective('public'));
        self::assertCount(1, $hub->updates);
        self::assertSame(['forecast/hourly/48.85/2.35'], $hub->updates[0]->getTopics());
        self::assertSame('forecast.cursor', $hub->updates[0]->getType());

        $transport = static::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $sent = $transport->getSent();
        self::assertCount(1, $sent, 'one FetchHourlyForecast dispatched for the missing day');
        foreach ($sent as $envelope) {
            self::assertInstanceOf(FetchHourlyForecast::class, $envelope->getMessage());
        }
    }

    public function testFreshHourlyForecastRendersFifteenRowsAndIsCacheable(): void
    {
        $client = static::createClient();
        $hub = new HourlyTestHub('hourly-cursor-1');
        static::getContainer()->set(HubInterface::class, $hub);

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        $position = new Geo(48.85, 2.35);
        $repository = static::getContainer()->get(HourlyForecastRepository::class);
        $repository->save(HourlyForecast::create($position, new \DateTimeImmutable('today'), $this->slots(), new \DateTimeImmutable('now')));

        $crawler = $client->request('GET', '/forecast/48.85/2.35/hours');

        self::assertResponseIsSuccessful();
        // Fully fresh → static, cacheable page: no live stream source, public TTL.
        self::assertCount(0, $crawler->filter('turbo-mercure-stream-source'));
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
        self::assertCount(0, $hub->updates);

        $transport = static::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        self::assertCount(0, $transport->getSent());
    }

    public function testSlugRouteRendersSpotNameCanonicalAndAmphtml(): void
    {
        $client = static::createClient();
        $hub = new HourlyTestHub('hourly-cursor-1');
        static::getContainer()->set(HubInterface::class, $hub);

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
        self::assertCount(0, $crawler->filter('turbo-mercure-stream-source'));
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
        $star = $crawler->filter('.forecast__favorite');
        self::assertCount(1, $star);
        self::assertSame('false', $star->attr('aria-pressed'));
        self::assertSame('cnhs', $star->attr('data-favorite-button-slug-value'));
    }

    public function testDailyPageLinksToHourlyView(): void
    {
        $client = static::createClient();
        $hub = new HourlyTestHub('hourly-cursor-1');
        static::getContainer()->set(HubInterface::class, $hub);

        $crawler = $client->request('GET', '/forecast/48.85/2.35');

        self::assertResponseIsSuccessful();
        self::assertSame('/forecast/48.85/2.35/hours', (string) $crawler->filter('.forecast__view-switch')->attr('href'));
    }

    public function testAmpRedirectsToCanonicalWhileFetchIsPending(): void
    {
        $client = static::createClient();
        $hub = new HourlyTestHub('hourly-cursor-1');
        static::getContainer()->set(HubInterface::class, $hub);

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();
        $em->persist(Spot::create('CNHS', 'cnhs', new Geo(48.8566, 2.3522), SpotType::FFV_CLUB, postcode: '75004'));
        $em->flush();

        $client->request('GET', '/forecast/cnhs/hours.amp');

        self::assertResponseRedirects('/forecast/cnhs/hours');
    }

    public function testAmpRendersFreshForecastWithoutStreamSource(): void
    {
        $client = static::createClient();
        $hub = new HourlyTestHub('hourly-cursor-1');
        static::getContainer()->set(HubInterface::class, $hub);

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = static::getContainer()->get(HourlyForecastRepository::class);
        $repository->save(HourlyForecast::create(new Geo(48.86, 2.35), new \DateTimeImmutable('today'), $this->slots(), new \DateTimeImmutable('now')));

        $em->persist(Spot::create('CNHS', 'cnhs', new Geo(48.8566, 2.3522), SpotType::FFV_CLUB, postcode: '75004'));
        $em->flush();

        $crawler = $client->request('GET', '/forecast/cnhs/hours.amp');

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('turbo-mercure-stream-source'));
        self::assertCount(15, $crawler->filter('.hour'));
        // No custom JS on AMP — the favorite button is not rendered there.
        self::assertCount(0, $crawler->filter('.forecast__favorite'));
        // AMP forbids inline styles: the wind arrow snaps to a bucket class instead.
        self::assertGreaterThan(0, $crawler->filter('[class*="slot__arrow--dir-"]')->count());
        self::assertCount(0, $crawler->filter('[style]'));
        self::assertSame('http://localhost/forecast/cnhs/hours', (string) $crawler->filter('link[rel="canonical"]')->attr('href'));
        // The hourly stylesheet rides along inside the single <style amp-custom>.
        self::assertStringContainsString('a4 portrait', (string) $client->getResponse()->getContent());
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

final class HourlyTestHub implements HubInterface
{
    /**
     * @var list<Update>
     */
    public array $updates = [];

    public function __construct(
        private readonly string $eventId,
    ) {
    }

    public function getPublicUrl(): string
    {
        return 'https://localhost/.well-known/mercure';
    }

    public function getFactory(): TokenFactoryInterface
    {
        // The forecast page mints a subscriber-authorization cookie
        // (mercure(..., {subscribe})), which requires a token factory on the hub.
        return new LcobucciFactory('!ChangeThisMercureHubJWTSecretKey!');
    }

    public function publish(Update $update): string
    {
        $this->updates[] = $update;

        return $this->eventId;
    }
}
