<?php

namespace App\Security\Voter;

use App\Entity\Game;
use App\Entity\Prediction;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Contrôle l'accès aux pronostics :
 * - anti-IDOR : seul le propriétaire d'un pronostic peut le modifier ou le supprimer
 * - intégrité métier : impossible de créer/modifier/supprimer un pronostic une fois le match commencé.
 *
 * @extends Voter<string, Game|Prediction>
 */
final class PredictionVoter extends Voter
{
    public const string CREATE = 'PREDICTION_CREATE';
    public const string EDIT = 'PREDICTION_EDIT';
    public const string DELETE = 'PREDICTION_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (self::CREATE === $attribute && $subject instanceof Game) {
            return true;
        }

        if (\in_array($attribute, [self::EDIT, self::DELETE], true) && $subject instanceof Prediction) {
            return true;
        }

        return false;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            $vote?->addReason('Utilisateur non authentifié.');

            return false;
        }

        if (self::CREATE === $attribute && $subject instanceof Game) {
            return $this->isGameOpenForPrediction($subject, $vote);
        }

        if ($subject instanceof Prediction) {
            // Protection anti-IDOR : vérifie que le pronostic appartient bien à l'utilisateur connecté
            if ($subject->getUser()?->getId() !== $user->getId()) {
                $vote?->addReason('Ce pronostic appartient à un autre utilisateur (anti-IDOR).');

                return false;
            }

            $game = $subject->getGame();
            if (null === $game) {
                return false;
            }

            return $this->isGameOpenForPrediction($game, $vote);
        }

        return false;
    }

    private function isGameOpenForPrediction(Game $game, ?Vote $vote): bool
    {
        if ('scheduled' !== $game->getStatus()) {
            $vote?->addReason('Le match n\'est plus ouvert aux pronostics (statut : '.$game->getStatus().').');

            return false;
        }

        $scheduledAt = $game->getScheduledAt();
        if (null === $scheduledAt || $scheduledAt <= new \DateTimeImmutable()) {
            $vote?->addReason('Le match a déjà commencé : les pronostics sont verrouillés.');

            return false;
        }

        return true;
    }
}
