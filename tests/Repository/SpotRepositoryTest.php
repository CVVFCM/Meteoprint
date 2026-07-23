<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Spot;
use App\Entity\SpotType;
use App\Repository\SpotRepository;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SpotRepositoryTest extends KernelTestCase
{
    public function testSaveSearchAndFindBySlug(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = $container->get(SpotRepository::class);
        $repository->save(Spot::create('CVVFCM', 'cvvfcm', new Geo(49.87, 4.60), SpotType::FFV_CLUB, postcode: '08170'));
        $repository->save(Spot::create('Bairon Nautic Club', 'bairon-nautic-club', new Geo(49.60, 4.70), SpotType::FFV_CLUB, postcode: '08380'));
        $repository->save(Spot::create('SNEH', 'sneh', new Geo(16.24, -61.53), SpotType::FFV_CLUB, postcode: '97110'));

        $found = $repository->search('cvvfcm');
        self::assertSame(
            ['CVVFCM'],
            array_map(static fn (Spot $s): string => $s->name, $found),
        );

        $bySlug = $repository->findOneBySlug('bairon-nautic-club');
        self::assertNotNull($bySlug);
        self::assertSame('Bairon Nautic Club', $bySlug->name);
        self::assertSame('08', $bySlug->departmentCode());

        self::assertSame(
            ['SNEH'],
            array_map(
                static fn (Spot $spot): string => $spot->name,
                $repository->findByDepartmentCode('971'),
            ),
        );
        self::assertSame(['08', '971'], $repository->findAllDepartmentCodes());
    }

    public function testTypeAwareQueriesAndInseeIndex(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = $container->get(SpotRepository::class);
        $repository->save(Spot::create('CVVFCM', 'cvvfcm', new Geo(49.87, 4.60), SpotType::FFV_CLUB, postcode: '08170'));
        $repository->save(Spot::create('Charleville-Mézières', 'charleville-mezieres-08000', new Geo(49.77, 4.72), SpotType::CITY, postcode: '08000', inseeCode: '08105'));
        $repository->save(Spot::create('Sainte-Colombe', 'sainte-colombe-69580', new Geo(45.88, 4.82), SpotType::CITY, postcode: '69580', inseeCode: '69190'));

        // Type-filtered department listing.
        self::assertSame(
            ['CVVFCM'],
            array_map(static fn (Spot $s): string => $s->name, $repository->findByDepartmentCode('08', SpotType::FFV_CLUB)),
        );
        self::assertSame(
            ['Charleville-Mézières'],
            array_map(static fn (Spot $s): string => $s->name, $repository->findByDepartmentCode('08', SpotType::CITY)),
        );

        // Type-filtered search.
        self::assertSame(
            ['Charleville-Mézières'],
            array_map(static fn (Spot $s): string => $s->name, $repository->search('charle', type: SpotType::CITY)),
        );
        self::assertSame([], $repository->search('charle', type: SpotType::FFV_CLUB));

        // Per-type department counts.
        self::assertSame(
            [
                ['code' => '08', 'name' => 'Ardennes', 'clubs' => 1, 'cities' => 1],
                ['code' => '69', 'name' => 'Rhône', 'clubs' => 0, 'cities' => 1],
            ],
            $repository->findAllDepartmentCodesWithCount(),
        );

        // Custom visitor-created spots stay out of public listings and search.
        $repository->save(Spot::create('Mon mouillage', 'mon-mouillage', new Geo(43.0, 6.0), SpotType::CUSTOM));
        self::assertSame([], $repository->search('mouillage'));
        self::assertNotContains(
            'mon-mouillage',
            array_map(static fn (Spot $s): string => $s->slug, $repository->findAllOrderedBySlug()),
        );
        $bySlug = $repository->findOneBySlug('mon-mouillage');
        self::assertNotNull($bySlug, 'custom spots stay resolvable by slug');
        self::assertTrue($bySlug->isCustom());

        // INSEE-keyed preload used by the import command (PHP casts the all-numeric
        // key to int; string lookups still hit thanks to key coercion).
        $indexed = $repository->findAllCitiesIndexedByInseeCode();
        self::assertSame(['08105', '69190'], array_map(strval(...), array_keys($indexed)));
        self::assertArrayHasKey('08105', $indexed);
        // All-numeric INSEE codes end up as int keys (PHP array key canonicalization).
        self::assertArrayHasKey(69190, $indexed);
        self::assertSame('Charleville-Mézières', $indexed['08105']->name);
        self::assertSame('Sainte-Colombe', $indexed[69190]->name);
    }
}
