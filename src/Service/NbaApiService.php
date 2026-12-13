<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\Player;
use App\Entity\Team;
use App\Repository\GameRepository;
use App\Repository\PlayerRepository;
use App\Repository\TeamRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Synchronise les équipes, classements (victoires/défaites), joueurs et matchs NBA
 * depuis API-Sports NBA v2 (https://v2.nba.api-sports.io) avec upserts idempotents par apiId.
 */
final class NbaApiService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly EntityManagerInterface $entityManager,
        private readonly TeamRepository $teamRepository,
        private readonly PlayerRepository $playerRepository,
        private readonly GameRepository $gameRepository,
        #[Autowire('%env(NBA_API_KEY)%')]
        private readonly string $apiKey,
        #[Autowire('%env(NBA_API_URL)%')]
        private readonly string $baseUrl,
    ) {
    }

    /**
     * Synchronise les 30 franchises NBA officielles + leur bilan V/D via /standings.
     *
     * @return array{created: int, updated: int}
     */
    public function syncTeams(int $season): array
    {
        $payload = $this->request('/teams');
        $created = 0;
        $updated = 0;

        /** @var array<int, Team> $teamsByApiId */
        $teamsByApiId = [];

        foreach ($payload['response'] ?? [] as $item) {
            if (!($item['nbaFranchise'] ?? false) || ($item['allStar'] ?? false)) {
                continue;
            }

            $conference = (string) ($item['leagues']['standard']['conference'] ?? '');
            if (!\in_array($conference, ['East', 'West'], true)) {
                continue;
            }

            $apiId = (int) $item['id'];
            $team = $this->teamRepository->findOneBy(['apiId' => $apiId]);
            if (null === $team) {
                $team = (new Team())->setApiId($apiId);
                $this->entityManager->persist($team);
                ++$created;
            } else {
                ++$updated;
            }

            $team
                ->setName((string) ($item['nickname'] ?? $item['name'] ?? 'Unknown'))
                ->setCity((string) ($item['city'] ?? 'Unknown'))
                ->setAbbreviation((string) ($item['code'] ?? 'NBA'))
                ->setConference($conference);

            $teamsByApiId[$apiId] = $team;
        }

        // Met à jour le bilan victoires/défaites via /standings (1 seul appel API)
        try {
            $standings = $this->request('/standings', [
                'league' => 'standard',
                'season' => $season,
            ]);

            foreach ($standings['response'] ?? [] as $row) {
                $teamApiId = (int) ($row['team']['id'] ?? 0);
                if (!isset($teamsByApiId[$teamApiId])) {
                    continue;
                }

                $teamsByApiId[$teamApiId]
                    ->setWins((int) ($row['win']['total'] ?? 0))
                    ->setLosses((int) ($row['loss']['total'] ?? 0));
            }
        } catch (\Throwable) {
            // Si le plan API ne couvre pas /standings pour cette saison, on garde les équipes synchronisées
        }

        $this->entityManager->flush();

        return ['created' => $created, 'updated' => $updated];
    }

    /**
     * Synchronise les joueurs par équipe (limité par $maxTeams pour préserver le quota gratuit 100 req/jour).
     *
     * @return array{created: int, updated: int, teamsSynced: int}
     */
    public function syncPlayers(int $season, int $maxTeams = 5): array
    {
        $teams = \array_slice($this->teamRepository->findAllOrderedByWins(), 0, $maxTeams);
        $created = 0;
        $updated = 0;
        $teamsSynced = 0;

        foreach ($teams as $team) {
            $teamApiId = $team->getApiId();
            if (null === $teamApiId) {
                continue;
            }

            $payload = $this->request('/players', [
                'team' => $teamApiId,
                'season' => $season,
            ]);

            foreach ($payload['response'] ?? [] as $item) {
                $apiId = (int) $item['id'];
                $player = $this->playerRepository->findOneBy(['apiId' => $apiId]);
                if (null === $player) {
                    $player = (new Player())->setApiId($apiId);
                    $this->entityManager->persist($player);
                    ++$created;
                } else {
                    ++$updated;
                }

                $standardLeague = $item['leagues']['standard'] ?? [];
                $jerseyRaw = $standardLeague['jersey'] ?? null;
                $jerseyNumber = is_numeric($jerseyRaw) ? (int) $jerseyRaw : null;

                $posRaw = trim((string) ($standardLeague['pos'] ?? ''));

                $player
                    ->setFirstName((string) ($item['firstname'] ?? $item['first_name'] ?? ''))
                    ->setLastName((string) ($item['lastname'] ?? $item['last_name'] ?? ''))
                    ->setPosition('' !== $posRaw ? $posRaw : null)
                    ->setJerseyNumber($jerseyNumber)
                    ->setTeam($team);
            }

            ++$teamsSynced;
            $this->entityManager->flush();
        }

        return ['created' => $created, 'updated' => $updated, 'teamsSynced' => $teamsSynced];
    }

    /**
     * Synchronise les matchs d'une saison (1 seul appel API /games?league=standard&season=...).
     *
     * @return array{created: int, updated: int}
     */
    public function syncGames(int $season): array
    {
        $teamsByApiId = $this->indexTeamsByApiId();
        $payload = $this->request('/games', [
            'league' => 'standard',
            'season' => $season,
        ]);

        $created = 0;
        $updated = 0;

        foreach ($payload['response'] ?? [] as $item) {
            $homeTeam = $teamsByApiId[(int) ($item['teams']['home']['id'] ?? 0)] ?? null;
            $awayTeam = $teamsByApiId[(int) ($item['teams']['visitors']['id'] ?? 0)] ?? null;

            if (null === $homeTeam || null === $awayTeam) {
                continue;
            }

            $apiId = (int) $item['id'];
            $game = $this->gameRepository->findOneBy(['apiId' => $apiId]);
            if (null === $game) {
                $game = (new Game())->setApiId($apiId);
                $this->entityManager->persist($game);
                ++$created;
            } else {
                ++$updated;
            }

            $startDate = (string) ($item['date']['start'] ?? 'now');
            $scheduledAt = new \DateTimeImmutable($startDate);

            $statusShort = (int) ($item['status']['short'] ?? 1);
            $statusLong = (string) ($item['status']['long'] ?? '');
            $status = $this->normalizeStatus($statusShort, $statusLong);

            $homePoints = $item['scores']['home']['points'] ?? $item['scores']['home']['total'] ?? null;
            $awayPoints = $item['scores']['visitors']['points'] ?? $item['scores']['visitors']['total'] ?? null;

            $game
                ->setHomeTeam($homeTeam)
                ->setAwayTeam($awayTeam)
                ->setScheduledAt($scheduledAt)
                ->setStatus($status)
                ->setHomeScore('scheduled' === $status || null === $homePoints ? null : (int) $homePoints)
                ->setAwayScore('scheduled' === $status || null === $awayPoints ? null : (int) $awayPoints);
        }

        $this->entityManager->flush();

        return ['created' => $created, 'updated' => $updated];
    }

    /**
     * @param array<string, int|string> $query
     *
     * @return array<string, mixed>
     */
    private function request(string $endpoint, array $query = []): array
    {
        if ('' === trim($this->apiKey)) {
            throw new \RuntimeException(
                'NBA_API_KEY est vide. Ajoute ta clé API-Sports dans .env.local (NBA_API_KEY=ta_cle).'
            );
        }

        $url = rtrim($this->baseUrl, '/').'/'.ltrim($endpoint, '/');

        $response = $this->httpClient->request('GET', $url, [
            'headers' => [
                'x-apisports-key' => $this->apiKey,
                'Accept' => 'application/json',
            ],
            'query' => $query,
            'timeout' => 20,
        ]);

        $data = $response->toArray();

        // API-Sports renvoie souvent HTTP 200 même en cas d'erreur de clé ou de quota, dans le champ "errors"
        if (!empty($data['errors'])) {
            $errors = \is_array($data['errors']) ? implode(' | ', array_map('strval', $data['errors'])) : (string) $data['errors'];
            throw new \RuntimeException('API-Sports NBA : '.$errors);
        }

        return $data;
    }

    /**
     * @return array<int, Team>
     */
    private function indexTeamsByApiId(): array
    {
        $indexed = [];
        foreach ($this->teamRepository->findAll() as $team) {
            if (null !== $team->getApiId()) {
                $indexed[$team->getApiId()] = $team;
            }
        }

        return $indexed;
    }

    private function normalizeStatus(int $statusShort, string $statusLong): string
    {
        $lower = strtolower(trim($statusLong));

        if (3 === $statusShort || str_contains($lower, 'finish') || 'final' === $lower) {
            return 'finished';
        }

        if (2 === $statusShort || str_contains($lower, 'in play') || str_contains($lower, 'halftime')) {
            return 'live';
        }

        return 'scheduled';
    }
}
