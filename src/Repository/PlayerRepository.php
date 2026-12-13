<?php

namespace App\Repository;

use App\Entity\Player;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Team;

/**
 * @extends ServiceEntityRepository<Player>
 */
class PlayerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Player::class);
    }

    public function findByTeamOrderedByPoints(Team $team): array{
        return $this->createQueryBuilder('p')->andWhere('p.team = :team')->setParameter('team', $team)->orderBy('p.pointsPerGame', 'DESC')->getQuery()->getResult();

    }
}
