<?php

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    /**
     * Matchs programmés à venir (avec homeTeam et awayTeam préchargées pour éviter le N+1).
     *
     * @return Game[]
     */
    public function findUpcomingGames(): array
    {
        return $this->createQueryBuilder('g')
            ->innerJoin('g.homeTeam', 'ht')
            ->addSelect('ht')
            ->innerJoin('g.awayTeam', 'at')
            ->addSelect('at')
            ->andWhere('g.status = :status')
            ->andWhere('g.scheduledAt > :now')
            ->setParameter('status', 'scheduled')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('g.scheduledAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Matchs récemment terminés ou en cours (pour affichage des résultats).
     *
     * @return Game[]
     */
    public function findRecentOrLiveGames(int $limit = 10): array
    {
        return $this->createQueryBuilder('g')
            ->innerJoin('g.homeTeam', 'ht')
            ->addSelect('ht')
            ->innerJoin('g.awayTeam', 'at')
            ->addSelect('at')
            ->andWhere('g.status IN (:statuses) OR g.scheduledAt <= :now')
            ->setParameter('statuses', ['live', 'finished'])
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('g.scheduledAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Matchs terminés ayant encore au moins un pronostic non noté (pointsEarned IS NULL).
     *
     * @return Game[]
     */
    public function findFinishedGamesWithUnscoredPredictions(): array
    {
        return $this->createQueryBuilder('g')
            ->innerJoin('g.predictions', 'p')
            ->addSelect('p')
            ->innerJoin('p.user', 'u')
            ->addSelect('u')
            ->andWhere('g.status = :status')
            ->andWhere('g.homeScore IS NOT NULL')
            ->andWhere('g.awayScore IS NOT NULL')
            ->andWhere('p.pointsEarned IS NULL')
            ->setParameter('status', 'finished')
            ->getQuery()
            ->getResult();
    }
}
