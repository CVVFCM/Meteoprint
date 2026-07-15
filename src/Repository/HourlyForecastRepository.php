<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HourlyForecast;
use App\ValueObject\Geo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HourlyForecast>
 */
final class HourlyForecastRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HourlyForecast::class);
    }

    public function findOneForDay(Geo $position, \DateTimeImmutable $day): ?HourlyForecast
    {
        return $this->findOneBy([
            'position' => $position,
            'day' => $day,
        ]);
    }

    public function save(HourlyForecast $forecast): void
    {
        $em = $this->getEntityManager();
        $em->persist($forecast);
        $em->flush();
    }
}
