# Mémoire du projet

Mémoire partagée et versionnée : décisions, préférences, points ouverts. À mettre à jour à la fin de chaque tâche significative.

## Point de reprise

2026-12-02, branche `feature/05-datas-models` : étape 4 de `PLAN.md` terminée (ADR 0001 et `docs/architecture/database-schema.md` validés par l'utilisateur ; entités `User`, `Category`, `Brand`, `Product`, `Order`, `OrderItem`, `PostalAddress`, enum `OrderStatus` ; migration `Version20261202104101` appliquée en dev ; `verificateur` OK, 0 test PHPUnit ; fiche `documentation-dev/2026-12-02_11-42_Etape-4-modele-de-donnees.md`). Entités et migration **non encore committées** à cette date (docs déjà committées, `d209b68`). Workflow `order_process` et `security.yaml` volontairement non configurés (étapes 9 et 7). Prochaine étape : étape 5, données de démo (agent `testeur` : factories Foundry, story, tests unitaires du modèle), sur une nouvelle branche après `/clear`.

## À faire

- [x] Créer la stack Docker de dev (`compose.yaml` : `nginx`, `php` 8.5-fpm, `database` MariaDB 11.4, `phpmyadmin`, `mailer` Mailpit) — agent `devops` (2026-11-30)
- [ ] Épingler la version de l'image Mailpit (actuellement `axllent/mailpit:latest`)
- [x] Générer le squelette Symfony 7.4 LTS `--webapp` — agent `dev-symfony` (2026-11-30)
- [x] Installer les bundles de la stack (Vich, Liip, EasyAdmin 5, Symfony UX, fixtures + Foundry) — agent `dev-symfony` (2026-12-02)
- [x] Modèle de données : entités, enum `OrderStatus`, migration initiale — agents `architecte`, `dev-symfony`, `migrations` (2026-12-02)
- [ ] Tests unitaires du modèle : `Order::addItem()` (totaux, refus hors `cart`), `OrderItem::fromProduct()` (copie snapshot), survie de l'image d'un `OrderItem` au remplacement de l'image produit — agent `testeur` (étape 5)
- [ ] Worker `messenger:consume async` dans la stack Docker (emails de confirmation via Messenger, ADR 0001) — agent `devops` (avant l'étape 10)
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
- Modèle de données (ADR 0001, `docs/architecture/database-schema.md`) (validé par l'utilisateur le 2026-12-02) : entités `User`, `Category` (hiérarchique, id `int`, slug unique), `Brand` (id `int`), `Product`, `Order` (table `customer_order`, adresse en `Embeddable` `PostalAddress`, totaux stockés en centimes, `reference` lisible unique, `paymentReference` unique), `OrderItem` (`readOnly`, id `int`, `product` en SET NULL) ; UUID stockés en `BINARY(16)` sous MariaDB ; montants/stocks en `INT UNSIGNED`, prix TTC sans TVA ; URL produit = UUID + slug cosmétique (2026-12-02).
- Workflow et stock (ADR 0001) (validé par l'utilisateur le 2026-12-02) : commande jamais persistée en `cart` (créée en mémoire puis transition `checkout` avant flush) ; marking store `method` sur `status`, `setStatus()` public `@internal` (exigé par `MethodMarkingStore`) ; décrément du stock sous verrou pessimiste (Order puis Products triés) dans la transaction du service qui applique `pay`, guard `pay` sur le stock ; Vich `products` en `delete_on_update/delete_on_remove: false` pour préserver l'image des `OrderItem` (2026-12-02).
- Choix utilisateur du modèle (2026-12-02) : entité `Brand` conservée ; compte client obligatoire pour commander (`Order.user` non nullable) ; pays livrés BE, NL, LU, FR ; prénom et nom obligatoires ; pas de vérification d'email pour l'instant ; frais de port à 0 ; prix TTC sans TVA détaillée ; pas de réservation de stock au checkout (le premier qui paie l'emporte) ; numéro de commande `CMD-AAAAMMJJ-XXXXXX` ; anonymisation RGPD des comptes plus tard (2026-12-02).
- Recettes Flex : `extra.symfony.allow-contrib: true` (recettes contrib nécessaires pour Vich et Liip) (2026-12-02).
- Images : mapping Vich `products` → `public/uploads/products/` (`SmartUniqueNamer`, contenu ignoré par Git, dossier suivi via `.gitkeep`) ; filtres Liip `product_thumb` (300×300) et `product_large` (800×800), driver `gd`, cache `public/media/cache/` (2026-12-02).

## Points ouverts

- Automatiser le contrôle de `strict_types` (ex. PHP-CS-Fixer `declare_strict_types`, en excluant `config/reference.php`) pour ne pas dépendre d'une remise manuelle après Flex (2026-12-02).
- `Order::setStatus()` est public (exigé par le `MethodMarkingStore`) mais réservé au workflow : prévoir un contrôle automatisé (PHPStan ou test d'architecture) interdisant tout appel hors workflow (2026-12-02).
