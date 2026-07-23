<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Favorite;
use App\Entity\Spot;
use App\Entity\SpotType;
use App\Repository\FavoriteRepository;
use App\Repository\SpotRepository;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

final class CustomSpotControllerTest extends WebTestCase
{
    public function testFormPageRenders(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/spots/nouveau');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('input[name="custom_spot[name]"]'));
        self::assertCount(1, $crawler->filter('input[name="custom_spot[visitorId]"]'));
        self::assertSame('noindex,follow', (string) $crawler->filter('meta[name="robots"]')->attr('content'));
    }

    public function testCoordinatesSubmissionCreatesCustomSpotAndFavoritesIt(): void
    {
        $client = static::createClient();
        $this->reset();
        $visitor = Uuid::v7();

        $client->request('POST', '/spots/nouveau', [
            'custom_spot' => [
                'name' => 'Mon mouillage',
                'place' => '43.1234,6.5678',
                'visitorId' => (string) $visitor,
            ],
        ]);

        self::assertResponseRedirects('/forecast/mon-mouillage');

        $spot = static::getContainer()->get(SpotRepository::class)->findOneBySlug('mon-mouillage');
        self::assertNotNull($spot);
        self::assertSame(SpotType::CUSTOM, $spot->type);
        self::assertNotNull($spot->createdBy);
        self::assertTrue($spot->createdBy->equals($visitor));
        self::assertNull($spot->postcode);
        // Rounded to the 2-decimal grid.
        self::assertSame(43.12, $spot->position->latitude);
        self::assertSame(6.57, $spot->position->longitude);

        // Auto-favorited.
        $favorites = static::getContainer()->get(FavoriteRepository::class)->findByVisitor($visitor);
        self::assertSame(['mon-mouillage'], array_map(static fn (Favorite $f): string => $f->spot->slug, $favorites));
    }

    public function testExistingSpotSelectionOnlyFavoritesIt(): void
    {
        $client = static::createClient();
        $this->reset();
        $visitor = Uuid::v7();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist(Spot::create('CVVFCM', 'cvvfcm', new Geo(49.87, 4.60), SpotType::FFV_CLUB, postcode: '08170'));
        $em->flush();

        $client->request('POST', '/spots/nouveau', [
            'custom_spot' => [
                'name' => 'Peu importe',
                'place' => 'spot:cvvfcm',
                'visitorId' => (string) $visitor,
            ],
        ]);

        self::assertResponseRedirects('/forecast/cvvfcm');
        self::assertCount(1, static::getContainer()->get(FavoriteRepository::class)->findByVisitor($visitor));
        // No new spot created.
        /** @var list<Spot> $allSpots */
        $allSpots = static::getContainer()->get(EntityManagerInterface::class)
            ->createQuery('SELECT s FROM '.Spot::class.' s')->getResult();
        self::assertCount(1, $allSpots);
    }

    public function testSlugCollisionGetsSuffixed(): void
    {
        $client = static::createClient();
        $this->reset();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist(Spot::create('CVVFCM', 'cvvfcm', new Geo(49.87, 4.60), SpotType::FFV_CLUB, postcode: '08170'));
        $em->flush();

        $client->request('POST', '/spots/nouveau', [
            'custom_spot' => [
                'name' => 'CVVFCM',
                'place' => '49.87,4.60',
                'visitorId' => (string) Uuid::v7(),
            ],
        ]);

        self::assertResponseRedirects('/forecast/cvvfcm-2');
    }

    public function testInvalidSubmissionsReturn422(): void
    {
        $client = static::createClient();
        $this->reset();

        // Blank name.
        $client->request('POST', '/spots/nouveau', [
            'custom_spot' => ['name' => '', 'place' => '43.0,6.0', 'visitorId' => (string) Uuid::v7()],
        ]);
        self::assertResponseStatusCodeSame(422);

        // Invalid place value.
        $client->request('POST', '/spots/nouveau', [
            'custom_spot' => ['name' => 'X', 'place' => 'not-a-place', 'visitorId' => (string) Uuid::v7()],
        ]);
        self::assertResponseStatusCodeSame(422);

        // Missing visitor id (no-JS submission).
        $client->request('POST', '/spots/nouveau', [
            'custom_spot' => ['name' => 'X', 'place' => '43.0,6.0', 'visitorId' => ''],
        ]);
        self::assertResponseStatusCodeSame(422);

        // Unknown existing spot.
        $client->request('POST', '/spots/nouveau', [
            'custom_spot' => ['name' => 'X', 'place' => 'spot:does-not-exist', 'visitorId' => (string) Uuid::v7()],
        ]);
        self::assertResponseStatusCodeSame(422);

        self::assertSame([], static::getContainer()->get(EntityManagerInterface::class)
            ->createQuery('SELECT s FROM '.Spot::class.' s')->getResult());
    }

    public function testCustomSpotForecastPageIsNoindex(): void
    {
        $client = static::createClient();
        $this->reset();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $custom = Spot::create('Mon mouillage', 'mon-mouillage', new Geo(43.0, 6.0), SpotType::CUSTOM, createdBy: Uuid::v7());
        $em->persist($custom);
        // Fresh forecasts for both days keep the page static (no Mercure hub needed).
        $slots = [new \App\ValueObject\ForecastSlot(hour: 9, weatherCode: 1, temperature: 15.0, windSpeed: 12.0, windDirection: 90, windGust: 18.0)];
        $em->persist(\App\Entity\Forecast::create($custom->position, new \DateTimeImmutable('today'), $slots, new \DateTimeImmutable('now')));
        $em->persist(\App\Entity\Forecast::create($custom->position, new \DateTimeImmutable('tomorrow'), $slots, new \DateTimeImmutable('now')));
        $em->flush();

        $crawler = $client->request('GET', '/forecast/mon-mouillage');

        self::assertResponseIsSuccessful();
        self::assertSame('noindex,follow', (string) $crawler->filter('meta[name="robots"]')->attr('content'));
        // Still starrable by its creator: the button renders (state hydrates client-side).
        self::assertCount(1, $crawler->filter('.forecast__favorite'));
    }

    private function reset(): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Favorite::class)->execute();
        $em->createQuery('DELETE FROM '.\App\Entity\Forecast::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();
    }
}
