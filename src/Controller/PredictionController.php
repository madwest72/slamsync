<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Prediction;
use App\Entity\User;
use App\Repository\GameRepository;
use App\Repository\PredictionRepository;
use App\Security\Voter\PredictionVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class PredictionController extends AbstractController
{
    #[Route('/games', name: 'app_game_index', methods: ['GET'])]
    public function index(GameRepository $gameRepository, PredictionRepository $predictionRepository): Response
    {
        $upcomingGames = $gameRepository->findUpcomingGames();
        $recentGames = $gameRepository->findRecentOrLiveGames();

        $user = $this->getUser();
        $userPredictions = $user instanceof User
            ? $predictionRepository->findByUserIndexedByGame($user)
            : [];

        return $this->render('prediction/index.html.twig', [
            'upcomingGames' => $upcomingGames,
            'recentGames' => $recentGames,
            'userPredictions' => $userPredictions,
        ]);
    }

    #[Route('/games/{id}/predict', name: 'app_prediction_submit', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function submit(
        Game $game,
        Request $request,
        PredictionRepository $predictionRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$this->isCsrfTokenValid('predict_game_'.$game->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $predictedWinnerId = $request->getPayload()->getInt('predicted_winner_id');
        $homeTeam = $game->getHomeTeam();
        $awayTeam = $game->getAwayTeam();

        // Validation stricte : le vainqueur choisi doit obligatoirement être une des deux équipes du match
        if ($homeTeam?->getId() === $predictedWinnerId) {
            $predictedWinner = $homeTeam;
        } elseif ($awayTeam?->getId() === $predictedWinnerId) {
            $predictedWinner = $awayTeam;
        } else {
            $this->addFlash('danger', 'Équipe invalide pour ce match.');

            return $this->redirectToRoute('app_game_index');
        }

        $existingPrediction = $predictionRepository->findOneByUserAndGame($user, $game);

        if (null !== $existingPrediction) {
            if (!$this->isGranted(PredictionVoter::EDIT, $existingPrediction)) {
                $this->addFlash('danger', 'Ce match a déjà commencé : impossible de modifier ton pronostic.');

                return $this->redirectToRoute('app_game_index');
            }

            $existingPrediction->setPredictedWinner($predictedWinner);
            $entityManager->flush();

            $this->addFlash('success', sprintf(
                'Pronostic mis à jour : %s %s vainqueur !',
                $predictedWinner->getCity(),
                $predictedWinner->getName()
            ));

            return $this->redirectToRoute('app_game_index');
        }

        if (!$this->isGranted(PredictionVoter::CREATE, $game)) {
            $this->addFlash('danger', 'Ce match a déjà commencé : les pronostics sont fermés.');

            return $this->redirectToRoute('app_game_index');
        }

        $prediction = (new Prediction())
            ->setUser($user)
            ->setGame($game)
            ->setPredictedWinner($predictedWinner);

        $entityManager->persist($prediction);
        $entityManager->flush();

        $this->addFlash('success', sprintf(
            'Pronostic enregistré : %s %s vainqueur !',
            $predictedWinner->getCity(),
            $predictedWinner->getName()
        ));

        return $this->redirectToRoute('app_game_index');
    }

    #[Route('/predictions/{id}/delete', name: 'app_prediction_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(
        Prediction $prediction,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_prediction_'.$prediction->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        // Vérification anti-IDOR + blocage après le coup d'envoi via PredictionVoter
        $this->denyAccessUnlessGranted(PredictionVoter::DELETE, $prediction);

        $entityManager->remove($prediction);
        $entityManager->flush();

        $this->addFlash('info', 'Pronostic annulé.');

        return $this->redirectToRoute('app_prediction_my');
    }

    #[Route('/my-predictions', name: 'app_prediction_my', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function myPredictions(PredictionRepository $predictionRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $predictions = $predictionRepository->findByUserOrderedByRecent($user);

        return $this->render('prediction/my.html.twig', [
            'predictions' => $predictions,
        ]);
    }
}
