<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Favorite;
use App\Entity\Spot;
use App\Entity\SpotType;
use App\Repository\FavoriteRepository;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

final class FavoriteApiTest extends WebTestCase
{
    public function testListValidatesVisitorAndNeverCaches(): void
    {
        $client = static::createClient();
        $this->reset();

        $client->request('GET', '/api/favorites', ['visitor' => 'not-a-uuid']);
        self::assertResponseStatusCodeSame(400);

        $client->request('GET', '/api/favorites', ['visitor' => (string) Uuid::v7()]);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('no-store', (string) $client->getResponse()->headers->get('Cache-Control'));
        self::assertSame('{"favorites":[]}', $client->getResponse()->getContent());
    }

    public function testAddListRemoveRoundTrip(): void
    {
        $client = static::createClient();
        $this->reset();
        $visitor = (string) Uuid::v7();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist(Spot::create('CVVFCM', 'cvvfcm', new Geo(49.87, 4.60), SpotType::FFV_CLUB, postcode: '08170'));
        $custom = Spot::create('Mon mouillage', 'mon-mouillage', new Geo(43.0, 6.0), SpotType::CUSTOM, createdBy: Uuid::fromString($visitor));
        $em->persist($custom);
        $em->flush();

        // Star the club, then the own custom spot.
        $this->post($client, ['visitor' => $visitor, 'slug' => 'cvvfcm']);
        self::assertResponseStatusCodeSame(201);
        $this->post($client, ['visitor' => $visitor, 'slug' => 'mon-mouillage']);
        self::assertResponseStatusCodeSame(201);

        // Duplicate add is idempotent.
        $this->post($client, ['visitor' => $visitor, 'slug' => 'cvvfcm']);
        self::assertResponseStatusCodeSame(204);

        $client->request('GET', '/api/favorites', ['visitor' => $visitor]);
        /** @var array{favorites: list<array{slug: string, name: string, custom: bool, deletable: bool, url: string, hoursUrl: string}>} $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['cvvfcm', 'mon-mouillage'], array_column($data['favorites'], 'slug'));
        self::assertSame([false, true], array_column($data['favorites'], 'custom'));
        self::assertSame([false, true], array_column($data['favorites'], 'deletable'));
        self::assertSame(['/forecast/cvvfcm', '/forecast/mon-mouillage'], array_column($data['favorites'], 'url'));
        self::assertSame(['/forecast/cvvfcm/hours', '/forecast/mon-mouillage/hours'], array_column($data['favorites'], 'hoursUrl'));

        // Remove is idempotent.
        $client->request('DELETE', '/api/favorites/cvvfcm?visitor='.$visitor);
        self::assertResponseStatusCodeSame(204);
        $client->request('DELETE', '/api/favorites/cvvfcm?visitor='.$visitor);
        self::assertResponseStatusCodeSame(204);

        $client->request('GET', '/api/favorites', ['visitor' => $visitor]);
        /** @var array{favorites: list<array{slug: string}>} $after */
        $after = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['mon-mouillage'], array_column($after['favorites'], 'slug'));
    }

    public function testAddRejectsBadInput(): void
    {
        $client = static::createClient();
        $this->reset();

        // Wrong content type (an HTML form could produce this) → 415.
        $client->request('POST', '/api/favorites', server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], content: 'visitor=x&slug=y');
        self::assertResponseStatusCodeSame(415);

        // Malformed JSON → 400.
        $client->request('POST', '/api/favorites', server: ['CONTENT_TYPE' => 'application/json'], content: '{nope');
        self::assertResponseStatusCodeSame(400);

        // Bad uuid → 400.
        $this->post($client, ['visitor' => 'nope', 'slug' => 'cvvfcm']);
        self::assertResponseStatusCodeSame(400);

        // Unknown slug → 404.
        $this->post($client, ['visitor' => (string) Uuid::v7(), 'slug' => 'does-not-exist']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testForeignCustomSpotIsNotFavoritable(): void
    {
        $client = static::createClient();
        $this->reset();

        $owner = Uuid::v7();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist(Spot::create('Secret', 'secret', new Geo(43.0, 6.0), SpotType::CUSTOM, createdBy: $owner));
        $em->flush();

        // Another visitor cannot star it — and its existence is not confirmed.
        $this->post($client, ['visitor' => (string) Uuid::v7(), 'slug' => 'secret']);
        self::assertResponseStatusCodeSame(404);

        // The owner can.
        $this->post($client, ['visitor' => (string) $owner, 'slug' => 'secret']);
        self::assertResponseStatusCodeSame(201);
    }

    public function testCustomSpotDeletion(): void
    {
        $client = static::createClient();
        $this->reset();

        $owner = Uuid::v7();
        $stranger = Uuid::v7();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $custom = Spot::create('Mon mouillage', 'mon-mouillage', new Geo(43.0, 6.0), SpotType::CUSTOM, createdBy: $owner);
        $club = Spot::create('CVVFCM', 'cvvfcm', new Geo(49.87, 4.60), SpotType::FFV_CLUB, postcode: '08170');
        $em->persist($custom);
        $em->persist($club);
        $em->flush();

        $favorites = static::getContainer()->get(FavoriteRepository::class);
        $favorites->save(Favorite::create($owner, $custom, new \DateTimeImmutable()));
        $favorites->save(Favorite::create($stranger, $custom, new \DateTimeImmutable()));

        $client->request('DELETE', '/api/spots/mon-mouillage?visitor=nope');
        self::assertResponseStatusCodeSame(400);

        $client->request('DELETE', '/api/spots/unknown-slug?visitor='.$owner);
        self::assertResponseStatusCodeSame(404);

        $client->request('DELETE', '/api/spots/mon-mouillage?visitor='.$stranger);
        self::assertResponseStatusCodeSame(403);

        $client->request('DELETE', '/api/spots/cvvfcm?visitor='.$owner);
        self::assertResponseStatusCodeSame(403, 'non-custom spots are never deletable');

        $client->request('DELETE', '/api/spots/mon-mouillage?visitor='.$owner);
        self::assertResponseStatusCodeSame(204);

        $em->clear();
        self::assertNull(static::getContainer()->get(\App\Repository\SpotRepository::class)->findOneBySlug('mon-mouillage'));
        self::assertSame([], $favorites->findByVisitor($owner));
        self::assertSame([], $favorites->findByVisitor($stranger), 'favorites of every visitor cascade away');
    }

    /**
     * @param array<string, string> $payload
     */
    private function post(KernelBrowser $client, array $payload): void
    {
        $client->request(
            'POST',
            '/api/favorites',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, \JSON_THROW_ON_ERROR),
        );
    }

    private function reset(): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Favorite::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();
    }
}
