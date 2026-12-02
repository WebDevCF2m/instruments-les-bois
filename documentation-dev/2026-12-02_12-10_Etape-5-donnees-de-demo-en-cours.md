# Étape 5 — Données de démo (en cours : base de test bloquée)

- **Date** : 2026-12-02 12:10
- **Branche** : feature/05-demo-and-datas

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | orchestration, choix utilisateur sur la base de test, diagnostic du droit MariaDB manquant, rédaction de la fiche, mise à jour de `MEMORY.md` |
| testeur | sonnet | factories, story de démo, images GD, purger hiérarchique, 6 classes de tests — 27 tests OK ; 2 classes d'intégration non exécutées (base de test inaccessible) |
| devops | sonnet | script d'init MariaDB accordant les droits sur `app\_test%`, montage dans `compose.yaml` — `docker compose config` OK |
| testeur (reprise) | sonnet | relance après le GRANT annoncé par l'utilisateur — bloqué : le droit n'est pas présent sur l'instance |

**Échecs et reprises** : `doctrine:database:create --env=test` refusé (« Access denied for user 'app'@'%' to database 'app_test' ») ; l'agent `testeur` a été bloqué par le contrôle des permissions sur le GRANT root et n'a pas contourné. L'utilisateur a choisi : script d'init durable (`devops`) + GRANT manuel. Le GRANT manuel n'a pas pris effet (`SHOW GRANTS` en `app` : seulement `app`.*) — cause probable : commande saisie dans PowerShell, où l'accent grave est un caractère d'échappement. Nouvelle méthode proposée : onglet SQL de phpMyAdmin, ou heredoc dans un terminal WSL.

## Fichier(s) modifié(s)

- `src/Factory/UserFactory.php` — créé
- `src/Factory/CategoryFactory.php` — créé
- `src/Factory/BrandFactory.php` — créé
- `src/Factory/ProductFactory.php` — créé
- `src/Story/AppStory.php` — modifié
- `src/DataFixtures/AppFixtures.php` — modifié
- `src/DataFixtures/DemoImageGenerator.php` — créé
- `src/DataFixtures/Purger/HierarchiePurgerFactory.php` — créé
- `config/services.yaml` — modifié
- `tests/Entity/OrderTest.php` — créé
- `tests/Entity/OrderItemTest.php` — créé
- `tests/Entity/PostalAddressValidationTest.php` — créé
- `tests/Integration/ConfigurationVichTest.php` — créé
- `tests/Integration/PersistanceModeleTest.php` — créé (non exécuté)
- `tests/Integration/AppStoryTest.php` — créé (non exécuté)
- `docker/mariadb/init/01-droits-base-test.sh` — créé
- `compose.yaml` — modifié
- `.claude/MEMORY.md` — modifié

Ces fichiers ont été committés par l'utilisateur (`4f7e3f5 demos and datas`).

## Résumé des changements

- Données de démo (`doctrine:fixtures:load -n`, rejouable) : 12 utilisateurs (`admin@example.com` ROLE_ADMIN, `client@example.com`, mot de passe de dev `password`, 10 clients), 15 catégories (7 racines + 8 sous-catégories), 9 marques réelles du domaine, 52 produits (8 non publiés, prix en centimes, pièces d'exception en stock 1–2), 0 commande (workflow `order_process` absent jusqu'à l'étape 9).
- Images de démo générées par GD (`demo-*.png`, 800×800) à chaque chargement, purgées au chargement suivant ; `.gitkeep` conservé ; rien de téléchargé.
- `HierarchiePurgerFactory` (surcharge du purger de fixtures en dev/test) : met `category.parent_id` à NULL avant la purge, l'auto-référence en RESTRICT faisant échouer le purger par défaut.
- Tests : `OrderTest`, `OrderItemTest`, `PostalAddressValidationTest`, `ConfigurationVichTest` — 27 tests, 61 assertions, OK.
- Script `docker/mariadb/init/01-droits-base-test.sh` (joué seulement à la création d'un volume neuf).

## Raison

Étape 5 de `PLAN.md` : catalogue de démo réaliste et premiers tests du modèle (montants en centimes, snapshot `OrderItem`, paiement unique).

## Vérification

Non terminée : `verificateur` pas encore lancé. Suite PHPUnit complète en échec (« Foundry could not reset the database ») tant que `app` n'a pas les droits sur `app\_test%`. `PersistanceModeleTest` et `AppStoryTest` jamais exécutés (assertions non validées, ex. slug « bec-clarinette-sib-b45 »).

## Mémoire

`.claude/MEMORY.md` : « Point de reprise » (reprise de l'étape 5), « À faire » (tests du modèle en partie faits, base de test), « Décisions » (images GD, pas de commandes de démo, purger hiérarchique, base de test).

## Message de commit proposé

```
feat: factories Foundry, story de démo avec images GD et premiers tests du modèle (étape 5)
```
(déjà committé par l'utilisateur sous `4f7e3f5` ; la fin de l'étape fera l'objet d'un commit complémentaire)
