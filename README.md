# TP-WEB2026-Symfony-With-Claude

## Accès rapide (environnement de dev Docker)

| Service | URL | Remarque |
|---|---|---|
| Site Symfony (Nginx) | <http://localhost:8000> | port surchargeable via `NGINX_PORT` |
| phpMyAdmin | <http://localhost:8080> | connexion automatique en `root` ; port via `PMA_PORT` |
| Mailpit (emails capturés) | <http://localhost:8025> | SMTP `mailer:1025` interne au réseau Docker ; port via `MAILPIT_PORT` |

### Commandes Docker principales

À lancer depuis la racine du projet (dans WSL) :

```bash
# Construire et démarrer la stack en arrière-plan
docker compose up -d --build

# Arrêter et supprimer les conteneurs (les données MariaDB sont conservées dans le volume)
docker compose down

# Ouvrir un shell dans le conteneur php
docker compose exec php bash

```

ou les raccourcis depuis `WSL` (voir `nano ~/.bashrc`)

```bash
alias dphp='docker compose exec php bash'
alias dup='docker compose up -d --build'
alias ddo='docker compose down'
```

Création d'un site d'e-commerce sur les instruments de musique de type bois à anche simple.

## Projet instruments de musique

Choix de la famille ou des sortes d'instruments :

Les bois à anche simple, principalement clarinettes et saxophones

## Liste des commandes claudes

- [Complètes](https://github.com/WebDevCF2m2026/Cours-Claude-Code-novembre-2026/blob/main/README.md)
- [Résumé](RESUME.md)

- [Conversation utilisateur/Claude](CONVERSATION.md)

## Prérequis à installer

[Prérequis à installer pour le projet](PREREQUIS.md)

## Plan pour bien débuter

[Plan pour débuter](PLAN.md)

# E-Commerce Sandbox (Symfony 7.4 LTS)

**Objectif** : Présentation d'une famille d'instruments de musique Les bois à anche simple, Ce dépôt contient une plateforme e-commerce factice (sandbox / démonstrateur technique) construite avec **Symfony 7.4 LTS**.
L'objectif est de produire un code de qualité production (architecture propre, typage strict, transactions ACID) tout en simulant les processus externes lourds (paiement, expédition, emails).

**Public cible** : Passionnés de musique et acheteurs d'instruments d'exception, vente d'instruments et de matériels liés à ceux-ci

**Langue du projet** : Ce projet se fait entièrement en français : code (commentaires, messages de validation, noms de commits), documentation, et échanges. Par contre, il sera dans un second temps mis dans des langues étrangères suivantes : 
- Anglais
- Néerlandais


**Stack** : Symfony 7.4 LTS --webapp | PHP 8.5 | MariaDB 11.4 | Docker en development | ImportMap | AssetMapper | Symfony UX.

**Stack Docker de dev** : 

En `WSL` sous Windows 11, utilisation d'images Docker

5 services : `nginx`, `php` (8.5-fpm), `database` (MariaDB 11.4), `phpmyadmin`, `mailer` (Mailpit). 
- **Langage :** PHP 8.5+ (`declare(strict_types=1);` obligatoire en haut de chaque fichier PHP).
- **ORM :** Doctrine ORM 3.x (Migrations obligatoires, aucun `doctrine:schema:update --force`).
- **Front-end :** Twig + **AssetMapper** (zéro Node.js / Webpack) + **Symfony UX** (`ux-twig-component`, `ux-live-component`, `ux-turbo`).
- **Gestion des Images :** `VichUploaderBundle` + `LiipImagineBundle` pour la génération de miniatures, stockées dans `public/uploads/products/`.
- **Back-office :** `EasyAdminBundle` 5.

**Environnements** : dev (Docker local) → préproduction (GitHub CI) | La production se fera dans un second temps.

