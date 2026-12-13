<?php

namespace App\Repository;

use App\Entity\Game;
use App\Entity\Prediction;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Prediction>
 */
class PredictionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Prediction::class);
    }

    /**
     * Retourne les pronostics d'un utilisateur indexés par game_id ([gameId => Prediction]).
     *
     * @return array<int, Prediction>
     */
    public function findByUserIndexedByGame(User $user): array
    {
        /** @var Prediction[] $predictions */
        $predictions = $this->createQueryBuilder('p')
            ->innerJoin('p.game', 'g')
            ->addSelect('g')
            ->innerJoin('p.predictedWinner', 'pw')
            ->addSelect('pw')
            ->andWhere('p.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();

        $indexed = [];
        foreach ($predictions as $prediction) {
            $gameId = $prediction->getGame()?->getId();
            if (null !== $gameId) {
                $indexed[$gameId] = $prediction;
            }
        }

        return $indexed;
    }

    /**
     * Historique des pronostics d'un utilisateur du plus récent au plus ancien.
     *
     * @return Prediction[]
     */
    public function findByUserOrderedByRecent(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.game', 'g')
            ->addSelect('g')
            ->innerJoin('g.homeTeam', 'ht')
            ->addSelect('ht')
            ->innerJoin('g.awayTeam', 'at')
            ->addSelect('at')
            ->innerJoin('p.predictedWinner', 'pw')
            ->addSelect('pw')
            ->andWhere('p.user = :user')
            ->setParameter('user', $user)
            ->orderBy('g.scheduledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByUserAndGame(User $user, Game $game): ?Prediction
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.user = :user')
            ->andWhere('p.game = :game')
            ->setParameter('user', $user)
            ->setParameter('game', $game)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
