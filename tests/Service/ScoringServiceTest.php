<?php

namespace App\Tests\Service;

use App\Entity\Game;
use App\Entity\Prediction;
use App\Entity\Team;
use App\Entity\User;
use App\Repository\GameRepository;
use App\Service\ScoringService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class ScoringServiceTest extends TestCase
{
    public function testScoreGameAwardsPointsAndIsIdempotent(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');

        $gameRepository = $this->createStub(GameRepository::class);
        $scoringService = new ScoringService($entityManager, $gameRepository);

        $homeTeam = $this->createTeamWithId(1, 'Lakers');
        $awayTeam = $this->createTeamWithId(2, 'Celtics');

        $winnerUser = (new User())->setEmail('win@test.local')->setUsername('Winner')->setPoints(20);
        $loserUser = (new User())->setEmail('lose@test.local')->setUsername('Loser')->setPoints(20);

        $game = (new Game())
            ->setHomeTeam($homeTeam)
            ->setAwayTeam($awayTeam)
            ->setHomeScore(115)
            ->setAwayScore(104)
            ->setStatus('finished')
            ->setScheduledAt(new \DateTimeImmutable('-2 hours'));

        $goodPrediction = (new Prediction())->setUser($winnerUser)->setPredictedWinner($homeTeam);
        $badPrediction = (new Prediction())->setUser($loserUser)->setPredictedWinner($awayTeam);

        $game->addPrediction($goodPrediction);
        $game->addPrediction($badPrediction);

        // 1er passage : note les 2 pronostics
        $scoredFirstPass = $scoringService->scoreGame($game);

        self::assertSame(2, $scoredFirstPass);
        self::assertSame(ScoringService::POINTS_CORRECT_PREDICTION, $goodPrediction->getPointsEarned());
        self::assertSame(0, $badPrediction->getPointsEarned());
        self::assertSame(30, $winnerUser->getPoints());
        self::assertSame(20, $loserUser->getPoints());

        // 2e passage : idempotent -> 0 pronostic recalculé, les points ne doublent pas !
        $scoredSecondPass = $scoringService->scoreGame($game);

        self::assertSame(0, $scoredSecondPass);
        self::assertSame(30, $winnerUser->getPoints());
    }

    public function testScoreGameIgnoresUnfinishedGame(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');

        $gameRepository = $this->createStub(GameRepository::class);
        $scoringService = new ScoringService($entityManager, $gameRepository);

        $homeTeam = $this->createTeamWithId(1, 'Spurs');
        $awayTeam = $this->createTeamWithId(2, 'Warriors');

        $user = (new User())->setEmail('u@test.local')->setUsername('Fan')->setPoints(0);

        $game = (new Game())
            ->setHomeTeam($homeTeam)
            ->setAwayTeam($awayTeam)
            ->setStatus('scheduled')
            ->setScheduledAt(new \DateTimeImmutable('+1 day'));

        $prediction = (new Prediction())->setUser($user)->setPredictedWinner($homeTeam);
        $game->addPrediction($prediction);

        self::assertSame(0, $scoringService->scoreGame($game));
        self::assertNull($prediction->getPointsEarned());
        self::assertSame(0, $user->getPoints());
    }

    private function createTeamWithId(int $id, string $name): Team
    {
        $team = (new Team())->setName($name);
        $ref = new \ReflectionProperty(Team::class, 'id');
        $ref->setValue($team, $id);

        return $team;
    }
}
