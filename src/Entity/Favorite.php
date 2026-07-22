<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FavoriteRepository;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\ManyToOne;
use Doctrine\ORM\Mapping\UniqueConstraint;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * A spot starred by an anonymous visitor. The visitor id is a browser-generated UUID
 * kept in localStorage — there is no account and no visitor table.
 */
#[Entity(repositoryClass: FavoriteRepository::class)]
#[UniqueConstraint(name: 'favorite_visitor_spot', fields: ['visitorId', 'spot'])]
class Favorite
{
    #[Id]
    #[GeneratedValue(strategy: 'NONE')]
    #[Column(type: UuidType::NAME)]
    public private(set) Uuid $id;

    #[Column(type: UuidType::NAME)]
    public private(set) Uuid $visitorId;

    #[ManyToOne(targetEntity: Spot::class)]
    #[JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public private(set) Spot $spot;

    #[Column(type: 'datetimetz_immutable')]
    public private(set) \DateTimeImmutable $createdAt;

    private function __construct(Uuid $visitorId, Spot $spot, \DateTimeImmutable $createdAt)
    {
        $this->id = Uuid::v7();
        $this->visitorId = $visitorId;
        $this->spot = $spot;
        $this->createdAt = $createdAt;
    }

    public static function create(Uuid $visitorId, Spot $spot, \DateTimeImmutable $createdAt): self
    {
        return new self($visitorId, $spot, $createdAt);
    }
}
