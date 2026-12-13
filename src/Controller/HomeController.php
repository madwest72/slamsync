<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\GameRepository;
use App\Repository\PredictionRepository;
use App\Repository\TeamRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        GameRepository $gameRepository,
        PredictionRepository $predictionRepository,
        TeamRepository $teamRepository,
        UserRepository $userRepository,
        AuthenticationUtils $authenticationUtils,
    ): Response {
        $upcomingGames = $gameRepository->findUpcomingGames();
        $recentGames = $gameRepository->findRecentOrLiveGames(4);
        $topTeams = \array_slice($teamRepository->findAllOrderedByWins(), 0, 5);
        $topPlayers = $userRepository->findLeaderboard(5);

        $user = $this->getUser();
        $userPredictions = $user instanceof User
            ? $predictionRepository->findByUserIndexedByGame($user)
            : [];

        return $this->render('home/index.html.twig', [
            'upcomingGames' => $upcomingGames,
            'recentGames' => $recentGames,
            'userPredictions' => $userPredictions,
            'topTeams' => $topTeams,
            'topPlayers' => $topPlayers,
            'last_username' => $authenticationUtils->getLastUsername(),
            'totalPredictions' => $predictionRepository->count([]),
        ]);
    }
}
