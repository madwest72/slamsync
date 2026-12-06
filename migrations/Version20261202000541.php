<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202000541 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create team and player tables and add favorite_team_id to user';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE player (id INT AUTO_INCREMENT NOT NULL, api_id INT NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, position VARCHAR(20) DEFAULT NULL, jersey_number INT DEFAULT NULL, points_per_game DOUBLE PRECISION NOT NULL, rebounds_per_game DOUBLE PRECISION NOT NULL, assists_per_game DOUBLE PRECISION NOT NULL, team_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_98197A6554963938 (api_id), INDEX IDX_98197A65296CD8AE (team_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE team (id INT AUTO_INCREMENT NOT NULL, api_id INT NOT NULL, name VARCHAR(100) NOT NULL, city VARCHAR(100) NOT NULL, abbreviation VARCHAR(10) NOT NULL, conference VARCHAR(20) NOT NULL, wins INT NOT NULL, losses INT NOT NULL, UNIQUE INDEX UNIQ_C4E0A61F54963938 (api_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE player ADD CONSTRAINT FK_98197A65296CD8AE FOREIGN KEY (team_id) REFERENCES team (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE user ADD favorite_team_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE user ADD CONSTRAINT FK_8D93D649743876C0 FOREIGN KEY (favorite_team_id) REFERENCES team (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_8D93D649743876C0 ON user (favorite_team_id)');
    }

    public function down(Schema $schema): void
    {
        // On supprime d'abord toutes les clés étrangères pointant vers `team` (depuis `player` et `user`)
        // avant de pouvoir exécuter `DROP TABLE team` sans erreur MySQL lors d'un rollback.
        $this->addSql('ALTER TABLE player DROP FOREIGN KEY FK_98197A65296CD8AE');
        $this->addSql('ALTER TABLE user DROP FOREIGN KEY FK_8D93D649743876C0');
        $this->addSql('DROP INDEX IDX_8D93D649743876C0 ON user');
        $this->addSql('ALTER TABLE user DROP favorite_team_id');
        $this->addSql('DROP TABLE player');
        $this->addSql('DROP TABLE team');
    }
}
