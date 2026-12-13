<?php

namespace App\Command;

use App\Service\NbaApiService;
use App\Service\ScoringService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:sync-nba',
    description: 'Synchronise les équipes, joueurs et matchs depuis API-Sports NBA v2 puis calcule les points des pronostics.',
)]
final class SyncNbaCommand extends Command
{
    public function __construct(
        private readonly NbaApiService $nbaApiService,
        private readonly ScoringService $scoringService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('season', null, InputOption::VALUE_REQUIRED, 'Année de la saison NBA (ex: 2023 ou 2024)', '2024')
            ->addOption('teams-only', null, InputOption::VALUE_NONE, 'Synchronise uniquement les équipes et le classement V/D')
            ->addOption('players-only', null, InputOption::VALUE_NONE, 'Synchronise uniquement les joueurs')
            ->addOption('games-only', null, InputOption::VALUE_NONE, 'Synchronise uniquement les matchs')
            ->addOption('score-only', null, InputOption::VALUE_NONE, 'Calcule uniquement les points des matchs terminés (sans appel API)')
            ->addOption('max-teams', null, InputOption::VALUE_REQUIRED, 'Nombre max d\'équipes pour la synchro joueurs (préserve le quota API)', '5');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $season = (int) $input->getOption('season');
        $maxTeams = max(1, (int) $input->getOption('max-teams'));

        $io->title(sprintf('SlamSync — Synchronisation API-Sports NBA (saison %d)', $season));

        $teamsOnly = (bool) $input->getOption('teams-only');
        $playersOnly = (bool) $input->getOption('players-only');
        $gamesOnly = (bool) $input->getOption('games-only');
        $scoreOnly = (bool) $input->getOption('score-only');

        $syncAll = !$teamsOnly && !$playersOnly && !$gamesOnly && !$scoreOnly;

        try {
            if ($syncAll || $teamsOnly) {
                $io->section('1. Équipes NBA & Classement V/D');
                $stats = $this->nbaApiService->syncTeams($season);
                $io->success(sprintf('Équipes synchronisées : %d créées, %d mises à jour.', $stats['created'], $stats['updated']));
            }

            if ($syncAll || $playersOnly) {
                $io->section(sprintf('2. Joueurs NBA (top %d équipes)', $maxTeams));
                $stats = $this->nbaApiService->syncPlayers($season, $maxTeams);
                $io->success(sprintf(
                    'Joueurs synchronisés (%d équipes) : %d créés, %d mis à jour.',
                    $stats['teamsSynced'],
                    $stats['created'],
                    $stats['updated']
                ));
            }

            if ($syncAll || $gamesOnly) {
                $io->section('3. Matchs NBA');
                $stats = $this->nbaApiService->syncGames($season);
                $io->success(sprintf('Matchs synchronisés : %d créés, %d mis à jour.', $stats['created'], $stats['updated']));
            }
        } catch (\Throwable $e) {
            $io->error('Erreur API NBA : '.$e->getMessage());

            return Command::FAILURE;
        }

        if ($syncAll || $gamesOnly || $scoreOnly) {
            $io->section('4. Calcul des points (ScoringService)');
            $scored = $this->scoringService->scoreAllFinishedGames();
            $io->success(sprintf('%d pronostic(s) noté(s) sur les matchs terminés.', $scored));
        }

        return Command::SUCCESS;
    }
}
