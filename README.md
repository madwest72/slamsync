# SlamSync — Pronostics & Statistiques NBA

Application web NBA développée avec **Symfony 8.1**, **PHP 8.4**, **Doctrine ORM**, **Tailwind CSS v4** et **Docker Compose**.

## Fonctionnalités

- **Authentification complète** : inscription avec validation & e-mail de bienvenue (`Symfony Mailer` + `Mailpit`), connexion protégée par CSRF et rate limiting (`login_throttling`), déconnexion.
- **Franchises & statistiques NBA** : classement des équipes, choix de la franchise favorite (`POST` + CSRF), fiches d'équipes avec effectifs et moyennes joueurs (`PPG`, `RPG`, `APG`).
- **Pronostics NBA & Classement** : parier sur le vainqueur avant le coup d'envoi, historique personnel, annulation avant début du match, calcul idempotent des points (`+10 pts` / bon prono via `ScoringService`) et leaderboard général.
- **Synchronisation API NBA** : commande CLI `app:sync-nba` connectée à **API-Sports NBA v2** via `Symfony HttpClient` avec upserts idempotents par `apiId`.

## Architecture & Sécurité (DevSecOps)

| Mesure | Implémentation |
| :--- | :--- |
| **Anti brute-force** | `symfony/rate-limiter` + `login_throttling` (5 tentatives max / 15 min) dans `config/packages/security.yaml` |
| **Anti-IDOR & verrou métier** | `PredictionVoter` (seul le propriétaire peut modifier/annuler son prono, et uniquement avant `scheduledAt`) |
| **Protection CSRF** | Jetons CSRF dédiés sur `/login`, `/teams/{id}/favorite`, `/games/{id}/predict` et `/predictions/{id}/delete` |
| **Intégrité BDD** | Index `UNIQUE (user_id, game_id)` sur `prediction` + `UNIQUE (api_id)` sur `team`, `player`, `game` |
| **Gestion des secrets** | `.env` ne contient que des valeurs par défaut ; les secrets (`DATABASE_URL`, `MAILER_DSN`, `NBA_API_KEY`) vivent dans `.env.local` (git-ignoré) |
| **CI GitHub Actions** | `.github/workflows/ci.yml` : `composer audit`, `PHPStan` (niveau 6), linters Symfony, `PHPUnit` (avec MySQL 8.4) et `docker build` |

## Stack Docker

- **`app`** (`php:8.4-apache`) → `http://localhost:8000`
- **`database`** (`mysql:8.4`, base `slamsync`) → port `3307`
- **`phpmyadmin`** → `http://localhost:8081`
- **`mailpit`** (boîte mail de dev) → `http://localhost:8025`

## Installation & Démarrage rapide

1. **Cloner le dépôt et configurer `.env.local`** :
   ```dotenv
   DATABASE_URL="mysql://app:app@database:3306/slamsync?serverVersion=8.4.0&charset=utf8mb4"
   MAILER_DSN=smtp://mailpit:1025
   NBA_API_URL=https://v2.nba.api-sports.io
   NBA_API_KEY=votre_cle_apisports
   ```
2. **Démarrer les conteneurs** :
   ```bash
   docker compose up -d --build
   ```
3. **Installer les dépendances, migrer et charger les données de démo** :
   ```bash
   docker compose exec -u www-data app composer install
   docker compose exec -u www-data app php bin/console doctrine:migrations:migrate --no-interaction
   docker compose exec -u www-data app php bin/console doctrine:fixtures:load --no-interaction
   docker compose exec -u www-data app php bin/console tailwind:build
   ```
   *(Compte de démonstration créé par les fixtures : `demo@slamsync.test` / `demo1234`.)*

## Commandes utiles

```bash
# Synchroniser les équipes, joueurs, matchs depuis API-Sports NBA v2 et calculer les points
docker compose exec -u www-data app php bin/console app:sync-nba --season=2024

# Calculer uniquement les points des matchs terminés (sans appel API)
docker compose exec -u www-data app php bin/console app:sync-nba --score-only

# Qualité, sécurité & tests
docker compose exec -u www-data app composer audit --locked
docker compose exec -u www-data app vendor/bin/phpstan analyse
docker compose exec -u www-data app vendor/bin/phpunit
```
