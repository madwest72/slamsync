<?php

namespace App\Tests\Security\Voter;

use App\Entity\Game;
use App\Entity\Prediction;
use App\Entity\Team;
use App\Entity\User;
use App\Security\Voter\PredictionVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class PredictionVoterTest extends TestCase
{
    private PredictionVoter $voter;

    protected function setUp(): void
    {
        $this->voter = new PredictionVoter();
    }

    public function testCreateAllowedOnUpcomingScheduledGame(): void
    {
        $user = $this->createUserWithId(1);
        $game = $this->createGame('scheduled', new \DateTimeImmutable('+2 hours'));

        $result = $this->voter->vote($this->createToken($user), $game, [PredictionVoter::CREATE]);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    public function testCreateDeniedWhenAnonymous(): void
    {
        $game = $this->createGame('scheduled', new \DateTimeImmutable('+2 hours'));

        $result = $this->voter->vote($this->createToken(null), $game, [PredictionVoter::CREATE]);

        self::assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    public function testCreateDeniedWhenGameAlreadyStarted(): void
    {
        $user = $this->createUserWithId(1);
        $game = $this->createGame('scheduled', new \DateTimeImmutable('-10 minutes'));

        $result = $this->voter->vote($this->createToken($user), $game, [PredictionVoter::CREATE]);

        self::assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    public function testCreateDeniedWhenGameIsFinished(): void
    {
        $user = $this->createUserWithId(1);
        $game = $this->createGame('finished', new \DateTimeImmutable('+2 hours'));

        $result = $this->voter->vote($this->createToken($user), $game, [PredictionVoter::CREATE]);

        self::assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    public function testEditAndDeleteAllowedForOwnerBeforeTipOff(): void
    {
        $owner = $this->createUserWithId(10);
        $game = $this->createGame('scheduled', new \DateTimeImmutable('+3 hours'));
        $prediction = (new Prediction())->setUser($owner)->setGame($game);

        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $this->voter->vote($this->createToken($owner), $prediction, [PredictionVoter::EDIT])
        );
        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $this->voter->vote($this->createToken($owner), $prediction, [PredictionVoter::DELETE])
        );
    }

    public function testAntiIdorDeniesOtherUserFromEditingOrDeletingPrediction(): void
    {
        $owner = $this->createUserWithId(10);
        $attacker = $this->createUserWithId(99);
        $game = $this->createGame('scheduled', new \DateTimeImmutable('+3 hours'));
        $prediction = (new Prediction())->setUser($owner)->setGame($game);

        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $this->voter->vote($this->createToken($attacker), $prediction, [PredictionVoter::EDIT])
        );
        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $this->voter->vote($this->createToken($attacker), $prediction, [PredictionVoter::DELETE])
        );
    }

    public function testOwnerCannotDeleteAfterGameStarted(): void
    {
        $owner = $this->createUserWithId(10);
        $game = $this->createGame('scheduled', new \DateTimeImmutable('-5 minutes'));
        $prediction = (new Prediction())->setUser($owner)->setGame($game);

        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $this->voter->vote($this->createToken($owner), $prediction, [PredictionVoter::DELETE])
        );
    }

    private function createUserWithId(int $id): User
    {
        $user = (new User())
            ->setEmail(sprintf('user%d@slamsync.test', $id))
            ->setUsername(sprintf('Player%d', $id));

        $ref = new \ReflectionProperty(User::class, 'id');
        $ref->setValue($user, $id);

        return $user;
    }

    private function createGame(string $status, \DateTimeImmutable $scheduledAt): Game
    {
        $home = (new Team())->setName('Lakers')->setAbbreviation('LAL');
        $away = (new Team())->setName('Celtics')->setAbbreviation('BOS');

        return (new Game())
            ->setHomeTeam($home)
            ->setAwayTeam($away)
            ->setStatus($status)
            ->setScheduledAt($scheduledAt);
    }

    private function createToken(?User $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }
}
