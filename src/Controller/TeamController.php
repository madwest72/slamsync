<?php

namespace App\Controller;

use App\Entity\User; 
use Doctrine\ORM\EntityManagerInterface;  
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\TeamRepository;
use App\Entity\Team;
use App\Repository\PlayerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TeamController extends AbstractController
{
    #[Route('/teams', name: 'app_team_index', methods: ['GET'])]
    public function index(TeamRepository $teamRepository): Response
    {
        $teams = $teamRepository->findAllOrderedByWins();

        return $this->render('team/index.html.twig', [
            'teams' => $teams,
        ]);
    }
    #[Route('/teams/{id}', name: 'app_team_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Team $team, PlayerRepository $playerRepository): Response
    {
        
        $players = $playerRepository->findByTeamOrderedByPoints($team);
        return $this->render('team/show.html.twig', [
            'team' => $team,
            'players' => $players,
        ]);


    }

    
    #[Route('/teams/{id}/favorite', name: 'app_team_favorite', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function favorite(Team $team, Request $request, EntityManagerInterface $entityManager): Response
    {
        if(!$this->isCsrfTokenValid('favorite_team_' . $team->getId(), $request->getPayload()->getString('_token'))){
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }
        $user = $this->getUser();
        if (!$user instanceof User){
            throw $this->createAccessDeniedException();
        }
        $user->setFavoriteTeam($team);
        $entityManager->flush();
        $this->addFlash('success', sprintf('%s %s définie comme équipe favorite !', $team->getCity(), $team->getName()));
        return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
    }

    #[Route('/my-team', name: 'app_my_team', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function myTeam(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User){
            throw $this->createAccessDeniedException();
        }
        $favoriteTeam = $user->getFavoriteTeam();
        if ($favoriteTeam !== null){
            return $this->redirectToRoute('app_team_show', ['id' => $favoriteTeam->getId()]);
        }
        else{
            $this->addFlash('info', 'Choisis d\'abord ton équipe favorite !');
            return $this->redirectToRoute('app_team_index');

        }

    }



}
