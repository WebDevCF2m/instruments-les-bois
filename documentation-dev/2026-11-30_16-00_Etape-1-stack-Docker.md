# Étape 1 — Stack Docker de développement

- **Date** : 2026-11-30 16:00
- **Branche** : feature/02-docker-with-devops

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | orchestration, relecture de `compose.yaml` / Nginx, mise à jour de `PLAN.md` et de la mémoire, rédaction de la fiche |
| devops | sonnet | création de la stack Docker (5 services), build et démarrage, vérifications réelles — OK |
| verificateur | haiku | contrôles d'infrastructure OK ; lints Symfony et PHPUnit non exécutables (pas encore de squelette) |

**Échecs et reprises** : pendant le premier build, Docker a perdu le socket WSL (SIGBUS côté client) ; le build a été relancé avec succès, sans changer d'agent ni de niveau. `devops` a aussi réécrit `compose.yaml`, `Dockerfile` et `default.conf` avec l'outil Write, car les heredocs passés via `wsl.exe` perdaient les `$` ; le contenu final a été relu.

## Fichier(s) modifié(s)

- `compose.yaml` — créé
- `docker/php/Dockerfile` — créé
- `docker/php/php.ini` — créé
- `docker/nginx/default.conf` — créé
- `.env.docker.example` — créé
- `PLAN.md` — modifié
- `.claude/MEMORY.md` — modifié
- `documentation-dev/2026-11-30_16-00_Etape-1-stack-Docker.md` — créé

## Résumé des changements

- Projet Compose `ecommerce-sandbox`, avec 5 services :
  - `nginx` : `nginx:1.28-alpine`, port 8000, racine `public/`. Seul `index.php` est exécuté, `/uploads/` est servi directement et le code est monté en lecture seule.
  - `php` : image construite depuis `php:8.5-fpm`. Extensions `intl`, `pdo_mysql`, `gd` (jpeg, webp, avif, freetype), `opcache` et `zip`, plus Composer 2 et la Symfony CLI. L'utilisateur est `www-data`, aligné sur UID/GID 1000. Variables `DATABASE_URL` et `MAILER_DSN` fournies.
  - `database` : `mariadb:11.4`, volume `database_data` et healthcheck `healthcheck.sh`.
  - `phpmyadmin` : `phpmyadmin:5`, port 8080.
  - `mailer` : `axllent/mailpit:latest`, interface web sur le port 8025, SMTP 1025 interne au réseau Docker.
- Identifiants de développement par défaut, surchargeables par variables d'environnement (voir `.env.docker.example`).
- `PLAN.md` : étape 1 cochée.
- `.claude/MEMORY.md` : « Point de reprise » mis à jour, tâche « À faire » cochée, nouvelle tâche (épingler Mailpit) et nouvelle décision Docker.

## Raison

Étape 1 de `PLAN.md` : il faut une stack de dev reproductible, qui sépare Nginx et PHP-FPM, avant de générer le squelette Symfony à l'étape 2.

## Vérification

Verdict de `verificateur` : **non exécutable**. C'est attendu, car le squelette Symfony n'existe pas encore.
- OK :
  - `docker compose config --quiet` ;
  - 5 services démarrés (`database` et `mailer` healthy) ;
  - `nginx -t` : syntaxe correcte ;
  - PHP 8.5.13, avec `intl`, `pdo_mysql`, `gd`, `zip` et Zend OPcache ;
  - HTTP : 8080 → 200, 8025 → 200, 8000 → 404 (attendu, pas encore de `public/`) ;
  - connexion PDO de `php` vers `database` (vérifiée par `devops`).
- Non exécutables : `lint:container`, `lint:twig`, `lint:yaml` et PHPUnit, car `bin/console` est absent. À revérifier après l'étape 2.

## Mémoire

`.claude/MEMORY.md` mis à jour : « Point de reprise », « À faire » et « Décisions ».

## Message de commit proposé

```
feat: ajouter la stack Docker de dev (nginx, php 8.5-fpm, MariaDB 11.4, phpMyAdmin, Mailpit)
```
