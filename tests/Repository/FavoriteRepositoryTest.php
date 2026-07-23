<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Favorite;
use App\Entity\Spot;
use App\Entity\SpotType;
use App\Repository\FavoriteRepository;
use App\ValueObject\Geo;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

final class FavoriteRepositoryTest extends KernelTestCase
{
    public function testFindByVisitorOrdersByCreationAndJoinsSpot(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Favorite::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = $container->get(FavoriteRepository::class);
        $visitor = Uuid::v7();
        $other = Uuid::v7();

        $first = Spot::create('CVVFCM', 'cvvfcm', new Geo(49.87, 4.60), SpotType::FFV_CLUB, postcode: '08170');
        $second = Spot::create('Charleville-Mézières', 'charleville-mezieres-08000', new Geo(49.77, 4.72), SpotType::CITY, postcode: '08000', inseeCode: '08105');
        $em->persist($first);
        $em->persist($second);
        $em->flush();

        $repository->save(Favorite::create($visitor, $second, new \DateTimeImmutable('2026-07-22 10:00:00')), false);
        $repository->save(Favorite::create($visitor, $first, new \DateTimeImmutable('2026-07-22 09:00:00')), false);
        $repository->save(Favorite::create($other, $first, new \DateTimeImmutable('2026-07-22 08:00:00')));

        $favorites = $repository->findByVisitor($visitor);

        self::assertSame(
            ['cvvfcm', 'charleville-mezieres-08000'],
            array_map(static fn (Favorite $f): string => $f->spot->slug, $favorites),
        );

        self::assertNotNull($repository->findOneByVisitorAndSpot($visitor, $first));
        self::assertNull($repository->findOneByVisitorAndSpot(Uuid::v7(), $first));
    }

    public function testDuplicateFavoriteViolatesUniqueConstraint(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Favorite::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = $container->get(FavoriteRepository::class);
        $visitor = Uuid::v7();
        $spot = Spot::create('CVVFCM', 'cvvfcm', new Geo(49.87, 4.60), SpotType::FFV_CLUB, postcode: '08170');
        $em->persist($spot);
        $em->flush();

        $repository->save(Favorite::create($visitor, $spot, new \DateTimeImmutable()));

        $this->expectException(UniqueConstraintViolationException::class);
        $repository->save(Favorite::create($visitor, $spot, new \DateTimeImmutable()));
    }

    public function testDeletingTheSpotCascadesToFavorites(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Favorite::class)->execute();
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = $container->get(FavoriteRepository::class);
        $visitor = Uuid::v7();
        $spot = Spot::create('Mouillage', 'mouillage', new Geo(43.0, 6.0), SpotType::CUSTOM, createdBy: $visitor);
        $em->persist($spot);
        $em->flush();

        $repository->save(Favorite::create($visitor, $spot, new \DateTimeImmutable()));

        $em->remove($spot);
        $em->flush();
        $em->clear();

        self::assertSame([], $repository->findByVisitor($visitor));
    }
}
