<?php

namespace App\Service;

use App\Entity\Game;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Calcule et attribue les points aux utilisateurs lorsque les matchs se terminent.
 * Idempotent : un pronostic déjà noté (pointsEarned !== null) n'est jamais recomptabilisé.
 */
final class ScoringService
{
    public const int POINTS_CORRECT_PREDICTION = 10;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
    ) {
    }

    /**
     * Note tous les pronostics d'un match terminé et retourne le nombre de pronostics traités.
     */
    public function scoreGame(Game $game): int
    {
        if ('finished' !== $game->getStatus()) {
            return 0;
        }

        $homeScore = $game->getHomeScore();
        $awayScore = $game->getAwayScore();
        if (null === $homeScore || null === $awayScore) {
            return 0;
        }

        $winner = null;
        if ($homeScore > $awayScore) {
            $winner = $game->getHomeTeam();
        } elseif ($awayScore > $homeScore) {
            $winner = $game->getAwayTeam();
        }

        $scoredCount = 0;

        foreach ($game->getPredictions() as $prediction) {
            // Sécurité anti-double comptage : on ignore les pronostics déjà notés
            if (null !== $prediction->getPointsEarned()) {
                continue;
            }

            $isCorrect = null !== $winner
                && $prediction->getPredictedWinner()?->getId() === $winner->getId();

            $points = $isCorrect ? self::POINTS_CORRECT_PREDICTION : 0;
            $prediction->setPointsEarned($points);

            if ($points > 0) {
                $user = $prediction->getUser();
                if (null !== $user) {
                    $user->setPoints(($user->getPoints() ?? 0) + $points);
                }
            }

            ++$scoredCount;
        }

        if ($scoredCount > 0) {
            $this->entityManager->flush();
        }

        return $scoredCount;
    }

    /**
     * Parcourt tous les matchs terminés avec des pronostics non notés et calcule leurs points.
     */
    public function scoreAllFinishedGames(): int
    {
        $totalScored = 0;

        foreach ($this->gameRepository->findFinishedGamesWithUnscoredPredictions() as $game) {
            $totalScored += $this->scoreGame($game);
        }

        return $totalScored;
    }
}
