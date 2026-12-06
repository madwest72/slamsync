<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206115250 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE game (id INT AUTO_INCREMENT NOT NULL, api_id INT NOT NULL, scheduled_at DATETIME NOT NULL, home_score INT DEFAULT NULL, away_score INT DEFAULT NULL, status VARCHAR(20) NOT NULL, home_team_id INT NOT NULL, away_team_id INT NOT NULL, UNIQUE INDEX UNIQ_232B318C54963938 (api_id), INDEX IDX_232B318C9C4C13F6 (home_team_id), INDEX IDX_232B318C45185D02 (away_team_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE prediction (id INT AUTO_INCREMENT NOT NULL, points_earned INT DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, game_id INT NOT NULL, predicted_winner_id INT NOT NULL, UNIQUE INDEX uniq_user_game_prediction (user_id, game_id), INDEX IDX_36396FC8A76ED395 (user_id), INDEX IDX_36396FC8E48FD905 (game_id), INDEX IDX_36396FC819EAE00D (predicted_winner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE game ADD CONSTRAINT FK_232B318C9C4C13F6 FOREIGN KEY (home_team_id) REFERENCES team (id)');
        $this->addSql('ALTER TABLE game ADD CONSTRAINT FK_232B318C45185D02 FOREIGN KEY (away_team_id) REFERENCES team (id)');
        $this->addSql('ALTER TABLE prediction ADD CONSTRAINT FK_36396FC8A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE prediction ADD CONSTRAINT FK_36396FC8E48FD905 FOREIGN KEY (game_id) REFERENCES game (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE prediction ADD CONSTRAINT FK_36396FC819EAE00D FOREIGN KEY (predicted_winner_id) REFERENCES team (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game DROP FOREIGN KEY FK_232B318C9C4C13F6');
        $this->addSql('ALTER TABLE game DROP FOREIGN KEY FK_232B318C45185D02');
        $this->addSql('ALTER TABLE prediction DROP FOREIGN KEY FK_36396FC8A76ED395');
        $this->addSql('ALTER TABLE prediction DROP FOREIGN KEY FK_36396FC8E48FD905');
        $this->addSql('ALTER TABLE prediction DROP FOREIGN KEY FK_36396FC819EAE00D');
        $this->addSql('DROP TABLE game');
        $this->addSql('DROP TABLE prediction');
    }
}
