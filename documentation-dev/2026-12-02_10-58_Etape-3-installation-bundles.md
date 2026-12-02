# Étape 3 — Installation des bundles de la stack

- **Date** : 2026-12-02 10:58
- **Branche** : feature/04-install-bundles

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | orchestration, relecture des configurations Vich/Liip et du diff, rédaction de la fiche, mise à jour de `MEMORY.md` et `PLAN.md` |
| dev-symfony | sonnet | installation des bundles dans le conteneur `php`, recettes Flex, configuration minimale Vich/Liip, remise de `strict_types` — terminé |
| verificateur | haiku | PHPUnit, `lint:container`, `lint:twig`, `lint:yaml`, contrôle `strict_types` — OK |

**Échecs et reprises** : aucun

## Fichier(s) modifié(s)

- `composer.json` — modifié
- `composer.lock` — modifié
- `symfony.lock` — modifié
- `config/bundles.php` — modifié
- `config/reference.php` — modifié
- `importmap.php` — modifié
- `assets/controllers.json` — modifié
- `phpunit.dist.xml` — modifié
- `.gitignore` — modifié
- `config/packages/vich_uploader.yaml` — créé
- `config/packages/liip_imagine.yaml` — créé
- `config/packages/twig_component.yaml` — créé
- `config/packages/workflow.yaml` — créé
- `config/packages/zenstruck_foundry.yaml` — créé
- `config/routes/easyadmin.yaml` — créé
- `config/routes/liip_imagine.yaml` — créé
- `config/routes/ux_live_component.yaml` — créé
- `src/DataFixtures/AppFixtures.php` — créé
- `src/Story/AppStory.php` — créé
- `public/uploads/products/.gitkeep` — créé
- `.claude/MEMORY.md` — modifié
- `PLAN.md` — modifié

## Résumé des changements

- Paquets installés : `vich/uploader-bundle` 3.0.0, `liip/imagine-bundle` 2.19.0, `easycorp/easyadmin-bundle` 5.10.4, `symfony/ux-twig-component` 3.8.0, `symfony/ux-live-component` 3.8.1, `symfony/workflow` 7.4.24 ; en `--dev` : `doctrine/doctrine-fixtures-bundle` 4.3.1, `zenstruck/foundry` 2.17.1. `symfony/ux-turbo` 3.8.0 était déjà présent. Dépendances induites : `symfony/uid`, `twig/html-extra`, `jms/metadata`, `symfony/polyfill-uuid`.
- `extra.symfony.allow-contrib` passé à `true` pour appliquer les recettes contrib (Vich, Liip).
- Vich : mapping `products` → `public/uploads/products`, `SmartUniqueNamer`, `db_driver: orm`.
- Liip : driver `gd`, filtres `product_thumb` (300×300 outbound) et `product_large` (800×800 inset) ; cache dans `public/media/cache/`.
- Workflow : `framework.workflows: null` — `order_process` reporté à l'étape 9. EasyAdmin : routes de la recette seulement, Dashboard reporté à l'étape 11.
- `.gitignore` : contenu de `public/uploads/products/` ignoré, dossier suivi via `.gitkeep`.
- `declare(strict_types=1);` remis dans `config/bundles.php` et ajouté dans `AppFixtures.php` et `AppStory.php`.
- Aucune migration ajoutée, aucune dépendance Node.js.

## Raison

Étape 3 de `PLAN.md` : disposer de toutes les briques de la stack (CLAUDE.md §2.2) avant le modèle de données (étape 4).

## Vérification

Verdict de `verificateur` : **OK** — `lint:container`, `lint:twig templates/`, `lint:yaml config/` (32 fichiers) en code 0 ; PHPUnit en code 0 mais « No tests executed » (aucun test à ce stade) ; `strict_types` présent partout sauf `config/reference.php` (exception documentée). `http://localhost:8000` répond 404 : attendu, des routes existent désormais (Liip, Live Component) mais aucune pour `/`, donc la page d'accueil Symfony par défaut ne s'affiche plus.

Remarques : la recette `symfony/security-csrf` a été ignorée par Flex (conflit de versions, sans impact constaté). La règle `/public/media/cache/` ajoutée par la recette Liip est redondante avec `/public/media/` déjà ignoré (sans effet).

## Mémoire

`.claude/MEMORY.md` mis à jour : « Point de reprise », « À faire » (bundles cochés), « Décisions » (`allow-contrib`, configuration Vich/Liip). `PLAN.md` : étape 3 cochée.

## Message de commit proposé

```
feat: installation des bundles de la stack (Vich, Liip, EasyAdmin 5, UX Live, Workflow, Foundry)
```
