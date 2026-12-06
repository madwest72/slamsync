<?php

namespace App\Entity;

use App\Repository\PlayerRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlayerRepository::class)]
class Player
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(unique: true)]
    private ?int $apiId = null;

    #[ORM\Column(length: 100)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    private ?string $lastName = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $position = null;

    #[ORM\Column(nullable: true)]
    private ?int $jerseyNumber = null;

    #[ORM\Column]
    private ?float $pointsPerGame = 0;

    #[ORM\Column]
    private ?float $reboundsPerGame = 0;

    #[ORM\Column]
    private ?float $assistsPerGame = 0;

    #[ORM\ManyToOne(inversedBy: 'players')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Team $team = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getApiId(): ?int
    {
        return $this->apiId;
    }

    public function setApiId(int $apiId): static
    {
        $this->apiId = $apiId;

        return $this;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getPosition(): ?string
    {
        return $this->position;
    }

    public function setPosition(?string $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getJerseyNumber(): ?int
    {
        return $this->jerseyNumber;
    }

    public function setJerseyNumber(?int $jerseyNumber): static
    {
        $this->jerseyNumber = $jerseyNumber;

        return $this;
    }

    public function getPointsPerGame(): ?float
    {
        return $this->pointsPerGame;
    }

    public function setPointsPerGame(float $pointsPerGame): static
    {
        $this->pointsPerGame = $pointsPerGame;

        return $this;
    }

    public function getReboundsPerGame(): ?float
    {
        return $this->reboundsPerGame;
    }

    public function setReboundsPerGame(float $reboundsPerGame): static
    {
        $this->reboundsPerGame = $reboundsPerGame;

        return $this;
    }

    public function getAssistsPerGame(): ?float
    {
        return $this->assistsPerGame;
    }

    public function setAssistsPerGame(float $assistsPerGame): static
    {
        $this->assistsPerGame = $assistsPerGame;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }
}
