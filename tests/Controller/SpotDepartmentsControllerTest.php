<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Spot;
use App\Entity\SpotType;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SpotDepartmentsControllerTest extends WebTestCase
{
    public function testDepartmentsIndexShowsPerTypeCounts(): void
    {
        $client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Spot::class)->execute();
        $em->persist(Spot::create('CVVFCM', 'cvvfcm', new Geo(49.87, 4.60), SpotType::FFV_CLUB, postcode: '08170'));
        $em->persist(Spot::create('Charleville-Mézières', 'charleville-mezieres-08000', new Geo(49.77, 4.72), SpotType::CITY, postcode: '08000', inseeCode: '08105'));
        $em->persist(Spot::create('Sainte-Colombe', 'sainte-colombe-69580', new Geo(45.88, 4.82), SpotType::CITY, postcode: '69580', inseeCode: '69190'));
        $em->flush();

        $crawler = $client->request('GET', '/spots/departements');

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Ardennes (08)', 'Rhône (69)'],
            $crawler->filter('.spot-departments__link')->each(static fn ($node): string => trim($node->text())),
        );

        $counts = $crawler->filter('.spot-departments__count')
            ->each(static fn ($node): string => preg_replace('/\s+/u', ' ', trim($node->text())) ?? '');
        // Both types in 08; zero-count segment hidden for the cities-only 69.
        self::assertSame(['1 club · 1 ville', '1 ville'], $counts);
    }
}
