# Mémoire du projet

Mémoire partagée et versionnée : décisions, préférences, points ouverts. À mettre à jour à la fin de chaque tâche significative.

## Point de reprise

2026-11-30, branche `feature/03-install-.dev-symfony` : étape 2 de `PLAN.md` terminée (squelette Symfony 7.4.25 `--webapp`, PHP 8.5.13, connecté à MariaDB et Mailpit ; `verificateur` OK, 0 test PHPUnit ; fiche `documentation-dev/2026-11-30_16-28_Etape-2-squelette-Symfony.md`). Squelette **non encore committé** à cette date (commit proposé dans la fiche). 2026-12-02, même branche : étape 2 revérifiée et 3 points ouverts tranchés (voir « Décisions » ; fiche `documentation-dev/2026-12-02_10-02_Points-ouverts-etape-2.md`). Prochaine étape : étape 3, installation des bundles (agent `dev-symfony`), sur une nouvelle branche après `/clear`.

## À faire

- [x] Créer la stack Docker de dev (`compose.yaml` : `nginx`, `php` 8.5-fpm, `database` MariaDB 11.4, `phpmyadmin`, `mailer` Mailpit) — agent `devops` (2026-11-30)
- [ ] Épingler la version de l'image Mailpit (actuellement `axllent/mailpit:latest`)
- [x] Générer le squelette Symfony 7.4 LTS `--webapp` — agent `dev-symfony` (2026-11-30)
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
- Contrainte PHP : `composer.json` exige `"php": ">=8.5"` et fige `config.platform.php` à `8.5` (2026-12-02).
- `strict_types` : `declare(strict_types=1);` aussi dans les fichiers de recettes Flex (`public/index.php`, `config/bundles.php`, `config/preload.php`). **`config/bundles.php` est réécrit par Flex à chaque ajout de bundle** : remettre la déclaration après chaque `composer require` d'un bundle. Seule exception : `config/reference.php`, régénéré automatiquement par Symfony (`cache:clear`), où la déclaration ne peut pas tenir (2026-12-02).
- `APP_SECRET` : la valeur de dev aléatoire reste dans `.env.dev` (committé, recette Flex standard, sans valeur réelle) ; la production passera par une variable d'environnement ou les secrets Symfony (`secrets:set`) (2026-12-02).

## Points ouverts

- Automatiser le contrôle de `strict_types` (ex. PHP-CS-Fixer `declare_strict_types`, en excluant `config/reference.php`) pour ne pas dépendre d'une remise manuelle après Flex (2026-12-02).
