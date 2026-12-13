<?php

namespace App\DataFixtures;

use App\Entity\Game;
use App\Entity\Player;
use App\Entity\Team;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $teamsData = [
            'LAL' => [
                'apiId' => 14,
                'city' => 'Los Angeles',
                'name' => 'Lakers',
                'conference' => 'West',
                'wins' => 47,
                'losses' => 35,
                'players' => [
                    [101, 'LeBron', 'James', 'F', 23, 25.7, 7.3, 8.3],
                    [102, 'Anthony', 'Davis', 'F-C', 3, 24.7, 12.6, 3.5],
                    [103, 'Austin', 'Reaves', 'G', 15, 15.9, 4.3, 5.5],
                ],
            ],
            'BOS' => [
                'apiId' => 2,
                'city' => 'Boston',
                'name' => 'Celtics',
                'conference' => 'East',
                'wins' => 64,
                'losses' => 18,
                'players' => [
                    [201, 'Jayson', 'Tatum', 'F', 0, 26.9, 8.1, 4.9],
                    [202, 'Jaylen', 'Brown', 'G-F', 7, 23.0, 5.5, 3.6],
                    [203, 'Derrick', 'White', 'G', 9, 15.2, 4.2, 5.2],
                ],
            ],
            'GSW' => [
                'apiId' => 10,
                'city' => 'Golden State',
                'name' => 'Warriors',
                'conference' => 'West',
                'wins' => 46,
                'losses' => 36,
                'players' => [
                    [301, 'Stephen', 'Curry', 'G', 30, 26.4, 4.5, 5.1],
                    [302, 'Draymond', 'Green', 'F', 23, 8.6, 7.2, 6.0],
                    [303, 'Jonathan', 'Kuminga', 'F', 0, 16.1, 4.8, 2.2],
                ],
            ],
            'SAS' => [
                'apiId' => 27,
                'city' => 'San Antonio',
                'name' => 'Spurs',
                'conference' => 'West',
                'wins' => 42,
                'losses' => 40,
                'players' => [
                    [401, 'Victor', 'Wembanyama', 'C', 1, 24.3, 11.0, 3.7],
                    [402, 'Devin', 'Vassell', 'G-F', 24, 19.5, 3.8, 4.1],
                    [403, 'Stephon', 'Castle', 'G', 5, 14.2, 3.6, 4.0],
                ],
            ],
            'DEN' => [
                'apiId' => 8,
                'city' => 'Denver',
                'name' => 'Nuggets',
                'conference' => 'West',
                'wins' => 57,
                'losses' => 25,
                'players' => [
                    [501, 'Nikola', 'Jokic', 'C', 15, 26.4, 12.4, 9.0],
                    [502, 'Jamal', 'Murray', 'G', 27, 21.2, 4.1, 6.5],
                    [503, 'Aaron', 'Gordon', 'F', 50, 13.9, 6.5, 3.5],
                ],
            ],
            'NYK' => [
                'apiId' => 20,
                'city' => 'New York',
                'name' => 'Knicks',
                'conference' => 'East',
                'wins' => 50,
                'losses' => 32,
                'players' => [
                    [601, 'Jalen', 'Brunson', 'G', 11, 28.7, 3.6, 6.7],
                    [602, 'Karl-Anthony', 'Towns', 'C-F', 32, 24.4, 12.8, 3.1],
                    [603, 'OG', 'Anunoby', 'F', 8, 16.2, 4.8, 2.1],
                ],
            ],
        ];

        /** @var array<string, Team> $teams */
        $teams = [];

        foreach ($teamsData as $abbr => $data) {
            $team = (new Team())
                ->setApiId($data['apiId'])
                ->setCity($data['city'])
                ->setName($data['name'])
                ->setAbbreviation($abbr)
                ->setConference($data['conference'])
                ->setWins($data['wins'])
                ->setLosses($data['losses']);

            $manager->persist($team);
            $teams[$abbr] = $team;

            foreach ($data['players'] as [$apiId, $firstName, $lastName, $position, $jersey, $ppg, $rpg, $apg]) {
                $player = (new Player())
                    ->setApiId($apiId)
                    ->setFirstName($firstName)
                    ->setLastName($lastName)
                    ->setPosition($position)
                    ->setJerseyNumber($jersey)
                    ->setPointsPerGame($ppg)
                    ->setReboundsPerGame($rpg)
                    ->setAssistsPerGame($apg)
                    ->setTeam($team);

                $manager->persist($player);
            }
        }

        // Quelques matchs de test (à venir + 1 terminé) pour préparer la Mission 6
        $gamesData = [
            [1001, $teams['LAL'], $teams['BOS'], new \DateTimeImmutable('+1 day 20:00'), null, null, 'scheduled'],
            [1002, $teams['SAS'], $teams['GSW'], new \DateTimeImmutable('+2 days 21:30'), null, null, 'scheduled'],
            [1003, $teams['DEN'], $teams['NYK'], new \DateTimeImmutable('-1 day 19:00'), 114, 108, 'finished'],
        ];

        foreach ($gamesData as [$apiId, $home, $away, $scheduledAt, $homeScore, $awayScore, $status]) {
            $game = (new Game())
                ->setApiId($apiId)
                ->setHomeTeam($home)
                ->setAwayTeam($away)
                ->setScheduledAt($scheduledAt)
                ->setHomeScore($homeScore)
                ->setAwayScore($awayScore)
                ->setStatus($status);

            $manager->persist($game);
        }

        // Utilisateur de démonstration pour se connecter facilement après un reload des fixtures
        $demoUser = (new User())
            ->setEmail('demo@slamsync.test')
            ->setUsername('DemoBaller')
            ->setPoints(30)
            ->setFavoriteTeam($teams['SAS']);
        $demoUser->setPassword($this->passwordHasher->hashPassword($demoUser, 'demo1234'));

        $manager->persist($demoUser);
        $manager->flush();
    }
}
