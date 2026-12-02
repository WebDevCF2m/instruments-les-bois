# ADR 0001 — Modèle de données initial

- **Date** : 2026-12-02
- **Statut** : accepté (validé par l'utilisateur le 2026-12-02)
- **Auteur** : agent `architecte`
- **Détail** : [`docs/architecture/database-schema.md`](../database-schema.md)

## Contexte

Étape 4 de `PLAN.md` : concevoir les entités de la boutique d'instruments à anche simple (clarinettes, saxophones, accessoires) avant toute implémentation. Contraintes de `CLAUDE.md` §4 : UUIDv7 pour `Product`, `Order`, `User` ; montants en centimes `int` ; `imageFilename` en `VARCHAR(255)` géré par Vich ; `OrderItem` snapshot immuable ; statut piloté uniquement par la `state_machine` `order_process` et la BackedEnum `OrderStatus` ; panier en session ; stock décrémenté sur `workflow.order_process.completed.pay` ; paiement derrière `PaymentGatewayInterface`. Versions installées : Doctrine ORM 3.8, DBAL 4.6, Symfony 7.4 (workflow 7.4.24), Vich 3.0, MariaDB 11.4. Traduction future en anglais et néerlandais.

## Décision

1. **Classification** : entité `Category` hiérarchique (auto-référence `parent`, 2 niveaux), identifiant `int` auto, `slug` unique ; entité `Brand` (identifiant `int`, nom et slug uniques), relation `Product.brand` nullable — sous réserve de validation produit. Identifiants `int` car ce sont des tables de référence publiques, adressées par slug.
2. **URL produit** : UUID obligatoire + slug cosmétique non unique (`/produit/{id}/{slug}`, redirection 301 si le slug ne correspond plus).
3. **Adresse de livraison** : `Embeddable` `PostalAddress` (colonnes `shipping_*`) copié dans `Order` à la création ; pas d'entité `Address` (carnet d'adresses) pour l'instant.
4. **`User`** : `id` UUIDv7, `email` unique (180), `roles` JSON, `password` (hash), `firstName`, `lastName`, `createdAt`.
5. **Totaux** : `subtotalInCents`, `shippingCostInCents` (0 par défaut), `totalInCents` **stockés** dans `Order`, calculés une seule fois dans `Order::addItem()` ; total de ligne `OrderItem` calculé (non stocké). Prix **TTC**, aucune colonne de TVA à ce stade.
6. **Contraintes** : tous les montants, stocks et quantités en `INT UNSIGNED` ; `onDelete` RESTRICT pour `Category`, `Brand`, `User` ; CASCADE pour `order_item.order_id` ; SET NULL pour `order_item.product_id` ; seule cascade Doctrine : `Order.items` en `persist` ; `createdAt` immuable partout, `updatedAt` sur `Product` (exigé par Vich) et `Order` ; table `customer_order` (mot réservé `ORDER`).
7. **État `cart`** : place initiale du workflow, mais **jamais persistée** ; l'`Order` est construite en mémoire au checkout puis passe immédiatement `checkout` (`cart` → `pending_payment`) avant le `flush`, dans une transaction.
8. **Statut** : marking store `method` sur `status` ; `setStatus(OrderStatus, array $context = [])` public car exigé par `MethodMarkingStore` (qui gère nativement les BackedEnum en 7.4), annoté `@internal` et réservé au workflow.
9. **Concurrence sur le stock** : verrou **pessimiste** (`PESSIMISTIC_WRITE`) sur l'`Order` puis sur ses `Product` triés par identifiant, dans une transaction ouverte par le service qui applique `pay` ; guard `pay` vérifiant le stock sur les lignes verrouillées ; l'abonné `completed.pay` exige une transaction active. Email de confirmation via Messenger (transport Doctrine), donc atomique avec la transaction.
10. **Snapshot image** : mapping Vich `products` avec `delete_on_update: false` et `delete_on_remove: false`, pour que le fichier cité par `OrderItem.productImage` survive à un remplacement ou une suppression d'image produit.
11. **Idempotence paiement** : `Order.paymentReference` nullable unique et `paidAt`, écrits une seule fois.
12. **`Order.reference`** : numéro lisible unique (`CMD-AAAAMMJJ-XXXXXX`) en plus de l'UUID.

## Alternatives écartées

- **UUID pour `Category` / `Brand` / `OrderItem`** : inutile (pas d'énumération à craindre, slugs publics ; `OrderItem` jamais exposé seul) et index plus lourds.
- **Type d'instrument en enum PHP** au lieu de `Category` : figé dans le code, non administrable dans EasyAdmin, non traduisible proprement.
- **Slug unique comme seul identifiant d'URL** : contredit `CLAUDE.md` (URL avec UUID) et complique la traduction (unicité par langue, redirections).
- **Entité `Address` liée à `Order`** : une modification de l'adresse altérerait l'historique ; un carnet d'adresses pourra s'ajouter plus tard et servir à pré-remplir le snapshot.
- **Totaux calculés à la volée** : le montant payé doit être figé et transmis tel quel à la passerelle ; recalculer expose à des écarts d'arrondi ou de règle future (frais, remises).
- **Colonnes de TVA dès maintenant** : aucune exigence de facture ; prix TTC suffisants pour un bac à sable B2C. Ajout possible par migration (`taxRateBasisPoints` sur `OrderItem`).
- **Commande `cart` persistée (panier en base)** : contredit `CLAUDE.md` §4.2 (panier en session), crée des commandes fantômes à purger et obligerait une adresse nullable (non supportée pour un `Embeddable` en ORM 3).
- **Verrou optimiste (`#[ORM\Version]`) sur `Product`** : toute édition back-office concurrente ferait échouer un paiement ; nécessite une logique de nouvel essai. Le `UPDATE ... SET stock = stock - :q WHERE stock >= :q` atomique reste une alternative acceptable, mais contourne l'unité de travail Doctrine et la validation par le guard.
- **Colonne SQL `ENUM` pour le statut** : chaque nouvel état imposerait un `ALTER TABLE`.
- **Copie de l'image dans un dossier `uploads/orders/`** : duplication de fichiers à chaque commande ; désactiver la suppression Vich suffit.
- **Historique des statuts (`OrderStatusHistory`)** : utile mais non demandé ; `paidAt` couvre le besoin immédiat, l'audit pourra s'appuyer plus tard sur les événements du workflow.

## Conséquences

- Les UUID sont stockés en `BINARY(16)` sous MariaDB : illisibles tels quels dans phpMyAdmin, et toute requête DQL doit typer le paramètre (`UuidType::NAME`).
- `config/packages/vich_uploader.yaml` doit être modifié (`delete_on_update` / `delete_on_remove: false`) ; les fichiers orphelins s'accumuleront jusqu'à l'écriture d'une commande de nettoyage qui épargne les fichiers cités par `order_item`.
- La première migration crée aussi `messenger_messages` (`auto_setup=0`) ; un worker `messenger:consume async` doit tourner pour que les emails atteignent Mailpit (à traiter par `devops`).
- Le service applicant `pay` porte la responsabilité de la transaction et des verrous ; l'abonné `completed.pay` n'est pas utilisable hors transaction.
- `setStatus()` public reste un point de vigilance : à surveiller en revue puis par un contrôle automatisé (PHPStan ou test d'architecture).
- Une pièce unique peut être mise dans deux commandes `pending_payment` ; seule la première payée l'obtient (pas de réservation de stock).
- Les décisions marquées « choix utilisateur » dans le schéma (marque, nom obligatoire, frais de port, pays livrés, format de référence, vérification d'email, réservation de stock, anonymisation) ont été validées par l'utilisateur le 2026-12-02 : recommandations retenues, pays livrés limités à BE, NL, LU, FR.
