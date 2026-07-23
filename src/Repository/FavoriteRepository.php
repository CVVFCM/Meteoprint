<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Favorite;
use App\Entity\Spot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<Favorite>
 */
final class FavoriteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Favorite::class);
    }

    /**
     * @return list<Favorite>
     */
    public function findByVisitor(Uuid $visitorId): array
    {
        /** @var list<Favorite> $result */
        $result = $this->createQueryBuilder('f')
            ->addSelect('s')
            ->join('f.spot', 's')
            ->andWhere('f.visitorId = :visitor')
            ->setParameter('visitor', $visitorId)
            ->orderBy('f.createdAt', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }

    public function findOneByVisitorAndSpot(Uuid $visitorId, Spot $spot): ?Favorite
    {
        return $this->findOneBy(['visitorId' => $visitorId, 'spot' => $spot]);
    }

    public function save(Favorite $favorite, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($favorite);
        if ($flush) {
            $em->flush();
        }
    }

    public function remove(Favorite $favorite): void
    {
        $em = $this->getEntityManager();
        $em->remove($favorite);
        $em->flush();
    }
}
