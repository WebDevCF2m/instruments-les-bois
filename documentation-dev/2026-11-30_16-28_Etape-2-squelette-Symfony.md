# Étape 2 — Squelette Symfony 7.4 LTS (webapp)

- **Date** : 2026-11-30 16:28
- **Branche** : feature/03-install-.dev-symfony

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | Orchestration, contrôle de `.env` et du `git status`, rédaction de la fiche, mise à jour de `MEMORY.md` et `PLAN.md` |
| dev-symfony | sonnet | Génération du squelette 7.4 `--webapp` dans le conteneur `php`, configuration `.env`, vérifications HTTP et base — réussi |
| verificateur | haiku | `lint:container`, `lint:twig`, `lint:yaml`, PHPUnit, `curl`, `git status` — OK (0 test exécuté) |

**Échecs et reprises** : `dev-symfony` a d'abord lancé par erreur un `composer require` sur l'hôte WSL (réécriture des chemins par Git Bash), dans un `/tmp/skeleton` hors dépôt ; processus arrêté, dossier supprimé, puis relance correcte dans le conteneur. Aucun effet sur le dépôt.

## Fichier(s) modifié(s)

- `.gitignore` — modifié (ajout de `/config/secrets/prod/prod.decrypt.private.php` et `/assets/vendor/`)
- `.editorconfig` — créé
- `.env` — créé (`DATABASE_URL` MariaDB 11.4, `MAILER_DSN` Mailpit, `APP_SECRET` vide)
- `.env.dev` — créé (recette Flex : `APP_SECRET` de dev)
- `.env.test` — créé
- `composer.json` — créé
- `composer.lock` — créé
- `symfony.lock` — créé
- `importmap.php` — créé
- `phpunit.dist.xml` — créé
- `bin/console` — créé
- `bin/phpunit` — créé
- `public/index.php` — créé
- `src/Kernel.php` — créé (`declare(strict_types=1);` ajouté)
- `src/Controller/.gitignore` — créé
- `src/Entity/.gitignore` — créé
- `src/Repository/.gitignore` — créé
- `tests/bootstrap.php` — créé (`declare(strict_types=1);` ajouté)
- `templates/base.html.twig` — créé
- `translations/.gitignore` — créé
- `migrations/.gitignore` — créé
- `assets/app.js` — créé
- `assets/stimulus_bootstrap.js` — créé
- `assets/controllers.json` — créé
- `assets/controllers/csrf_protection_controller.js` — créé
- `assets/controllers/hello_controller.js` — créé
- `assets/styles/app.css` — créé
- `config/bundles.php` — créé
- `config/preload.php` — créé
- `config/reference.php` — créé
- `config/routes.yaml` — créé
- `config/services.yaml` — créé
- `config/routes/framework.yaml` — créé
- `config/routes/security.yaml` — créé
- `config/routes/web_profiler.yaml` — créé
- `config/packages/asset_mapper.yaml` — créé
- `config/packages/cache.yaml` — créé
- `config/packages/csrf.yaml` — créé
- `config/packages/debug.yaml` — créé
- `config/packages/doctrine.yaml` — créé
- `config/packages/doctrine_migrations.yaml` — créé
- `config/packages/framework.yaml` — créé
- `config/packages/mailer.yaml` — créé
- `config/packages/messenger.yaml` — créé
- `config/packages/monolog.yaml` — créé
- `config/packages/notifier.yaml` — créé
- `config/packages/property_info.yaml` — créé
- `config/packages/routing.yaml` — créé
- `config/packages/security.yaml` — créé
- `config/packages/translation.yaml` — créé
- `config/packages/twig.yaml` — créé
- `config/packages/ux_turbo.yaml` — créé
- `config/packages/validator.yaml` — créé
- `config/packages/web_profiler.yaml` — créé

(`vendor/` et `var/` générés, ignorés par git.)

## Résumé des changements

- Squelette généré dans `/tmp/skeleton` du conteneur (`composer create-project symfony/skeleton:"7.4.*"`, `extra.symfony.docker=false`, `composer require webapp`), puis copié sans écrasement (`cp -an`) dans le dépôt.
- `compose.yaml` et `README.md` intacts, aucun `compose.override.yaml` créé.
- Versions : Symfony 7.4.25 (LTS), PHP 8.5.13, Doctrine ORM 3.8.0, DBAL 4.6.0, DoctrineBundle 3.4.2, PHPUnit 13.4.8.
- `.env` sans secret ; les variables `DATABASE_URL` / `MAILER_DSN` de `compose.yaml` restent prioritaires dans le conteneur.

## Raison

Étape 2 de `PLAN.md` : disposer d'une application Symfony opérationnelle dans la stack Docker, branchée sur MariaDB et Mailpit, avant l'installation des bundles (étape 3).

## Vérification

`verificateur` : **OK** — `lint:container` OK, `lint:twig` OK (1 fichier), `lint:yaml` OK (24 fichiers), PHPUnit sans erreur mais « No tests executed » (aucun test encore), `http://localhost:8000` renvoie 404 Symfony (normal sans route), `dbal:run-sql "SELECT 1"` OK.

Points à suivre : `composer.json` exige encore `"php": ">=8.2"` (à aligner sur 8.5 ?) ; `public/index.php` et `config/` sans `strict_types` (fichiers de recettes).

## Mémoire

`.claude/MEMORY.md` mis à jour : « Point de reprise », « À faire », « Points ouverts ». `PLAN.md` : étape 2 cochée.

## Message de commit proposé

```
feat: ajoute le squelette Symfony 7.4 LTS (webapp) configuré pour MariaDB et Mailpit
```
