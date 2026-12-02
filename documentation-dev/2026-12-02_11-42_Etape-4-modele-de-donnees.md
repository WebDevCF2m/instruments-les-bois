# Étape 4 — Modèle de données

- **Date** : 2026-12-02 11:42
- **Branche** : feature/05-datas-models

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | orchestration, recueil des choix utilisateur, passage des documents de conception au statut « validé », rédaction de la fiche, mise à jour de `MEMORY.md` et `PLAN.md` |
| architecte | opus | conception : `database-schema.md`, ADR 0001, décisions dans `MEMORY.md` — terminé |
| dev-symfony | sonnet | enum, 7 classes d'entité, 6 repositories, configuration Vich — mapping valide |
| migrations | sonnet | `make:migration`, relecture du SQL, application, test du `down()` — OK |
| verificateur | haiku | PHPUnit, lints, `schema:validate`, `migrations:status`, contrôles statiques — OK |

**Échecs et reprises** : aucun

## Fichier(s) modifié(s)

- `docs/architecture/database-schema.md` — créé (déjà committé par l'utilisateur, `d209b68`)
- `docs/architecture/decisions/0001-modele-de-donnees.md` — créé (déjà committé, `d209b68`)
- `src/Enum/OrderStatus.php` — créé
- `src/Entity/User.php` — créé
- `src/Entity/Category.php` — créé
- `src/Entity/Brand.php` — créé
- `src/Entity/Product.php` — créé
- `src/Entity/PostalAddress.php` — créé
- `src/Entity/Order.php` — créé
- `src/Entity/OrderItem.php` — créé
- `src/Repository/UserRepository.php` — créé
- `src/Repository/CategoryRepository.php` — créé
- `src/Repository/BrandRepository.php` — créé
- `src/Repository/ProductRepository.php` — créé
- `src/Repository/OrderRepository.php` — créé
- `src/Repository/OrderItemRepository.php` — créé
- `config/packages/vich_uploader.yaml` — modifié
- `migrations/Version20261202104101.php` — créé
- `.claude/MEMORY.md` — modifié
- `PLAN.md` — modifié

## Résumé des changements

- **Conception (`architecte`)** : `User`, `Category` (2 niveaux, id `int`, slug unique), `Brand` (id `int`), `Product`, `Order` (table `customer_order`, adresse de livraison `Embeddable` `PostalAddress`, totaux stockés en centimes, référence `CMD-AAAAMMJJ-XXXXXX`), `OrderItem` (snapshot `readOnly`). Commande jamais enregistrée en `cart` ; décrément du stock sous verrou pessimiste à la transition `pay` (étapes 9-10).
- **Choix utilisateur (2026-12-02)** : `Brand` conservée ; compte obligatoire ; pays livrés BE, NL, LU, FR ; autres recommandations retenues (prénom et nom obligatoires, pas de vérification d'email, frais de port à 0, TTC sans TVA, pas de réservation de stock, anonymisation RGPD plus tard).
- **Implémentation (`dev-symfony`)** :
  - UUIDv7 (`BINARY(16)`) pour `User`, `Product`, `Order` ; montants, stocks et quantités en `int` / `INT UNSIGNED` ;
  - `Order::addItem()` (refusé hors `cart`, recalcul des totaux), `markAsPaid()` à écriture unique, `setStatus()` public `@internal` (exigé par le `MethodMarkingStore` du workflow) ;
  - `OrderItem::fromProduct()` copie nom, image et prix ; `product` en SET NULL ;
  - `Product` `#[Vich\Uploadable]` avec `Assert\Image` (5 Mo, JPEG/PNG/WebP) ;
  - Vich `products` : `delete_on_update` et `delete_on_remove` à `false` pour préserver les images citées par les anciennes commandes.
- **Migration (`migrations`)** : 7 tables (`brand`, `category`, `customer_order`, `order_item`, `product`, `user`, `messenger_messages`), contraintes `ON DELETE` et index conformes au schéma, pas de table `file` parasite de Vich ; `down()` testé.

Écarts signalés par `dev-symfony` (acceptables) : `User::eraseCredentials()` vide (encore abstraite en 7.4) ; `Product` sans argument de constructeur (formulaires / EasyAdmin), `category` nullable côté PHP avec `Assert\NotNull` mais NOT NULL en base.

## Raison

Étape 4 de `PLAN.md` : poser le schéma avant les données de démo (étape 5), le catalogue (6), l'authentification (7) et le workflow (9).

## Vérification

Verdict de `verificateur` : **OK** — lints conteneur / Twig / YAML OK ; `doctrine:schema:validate` OK (mapping et base synchronisés) ; aucune migration en attente ; `strict_types` partout, aucun `float`, `setStatus(` uniquement dans `Order.php` (annoté `@internal`), aucun BLOB. Réserve : PHPUnit sans aucun test ; les tests unitaires de `Order::addItem()` et `OrderItem::fromProduct()` recommandés par l'architecte restent à écrire (`testeur`).

## Mémoire

`.claude/MEMORY.md` : « Point de reprise », « À faire » (tests du modèle), « Décisions » (modèle validé, choix utilisateur — ajoutés en cours d'action), « Points ouverts » (contrôle de `setStatus`). `PLAN.md` : étape 4 cochée.

## Message de commit proposé

```
feat: entités du modèle de données, enum OrderStatus et migration initiale (étape 4)
```
