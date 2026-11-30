# Mémoire du projet

Mémoire partagée et versionnée : décisions, préférences, points ouverts. À mettre à jour à la fin de chaque tâche significative.

## Point de reprise

2026-11-30, branche `feature/02-docker-with-devops` : étape 1 de `PLAN.md` terminée (stack Docker démarrée et vérifiée). Prochaine étape : étape 2, squelette Symfony 7.4 `--webapp` dans le conteneur `php` (agent `dev-symfony`), puis revérifier avec `verificateur` (lints et PHPUnit étaient non exécutables à l'étape 1).

## À faire

- [x] Créer la stack Docker de dev (`compose.yaml` : `nginx`, `php` 8.5-fpm, `database` MariaDB 11.4, `phpmyadmin`, `mailer` Mailpit) — agent `devops` (2026-11-30)
- [ ] Épingler la version de l'image Mailpit (actuellement `axllent/mailpit:latest`)
- [ ] Générer le squelette Symfony 7.4 LTS `--webapp` — agent `dev-symfony`
- [ ] Installer les bundles de la stack (Vich, Liip, EasyAdmin 5, Symfony UX, fixtures + Foundry)
- [ ] Rédiger `docs/devops/docker-setup.md` et `docs/architecture/overview.md` — agent `redacteur-docs`
- [ ] Mettre en place la CI GitHub Actions (préproduction)

## Décisions

- Fixtures de démo : `doctrine/doctrine-fixtures-bundle` + `zenstruck/foundry` (2026-11-26).
- Poste de dev : PHP 8.4 minimum, Composer et Symfony CLI aussi installés dans WSL pour l'outillage local ; le projet s'exécute toujours dans Docker (commandes via `docker compose exec php`, pas de `symfony serve`) (2026-11-27).
- Traçabilité : la session principale (jamais un sous-agent) rédige une fiche `documentation-dev/` par action ou enchaînement, selon `_modele.md`, à partir des comptes rendus « Fin de mission » normalisés des agents ; `redacteur-docs` se limite à `docs/` et `README.md` (2026-11-30).

- Famille d'instruments : **bois à anche simple**, principalement clarinettes et saxophones (source : README) (2026-11-30).
- Public cible : passionnés de musique et acheteurs d'instruments d'exception ; vente d'instruments et du matériel associé (source : README) (2026-11-30).
- Langues de la future traduction : anglais et néerlandais (source : README) (2026-11-30).
- Docker : conteneur `php` exécuté en `www-data` aligné sur UID/GID 1000 (fichiers générés appartenant à l'utilisateur WSL) ; `imagick` écarté (support PHP 8.5 incertain), `gd` suffit pour LiipImagine ; identifiants `DB_*` de dev par défaut dans `compose.yaml`, surchargeables (`.env.docker.example`) (2026-11-30).

## Points ouverts

- Aucun pour l'instant.
