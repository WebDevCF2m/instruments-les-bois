# Schéma de la base de données

> Statut : **validé par l'utilisateur le 2026-12-02** (étape 4 de `PLAN.md`) — voir l'ADR [`0001-modele-de-donnees.md`](decisions/0001-modele-de-donnees.md).
> Les éléments marqués **[choix utilisateur]** relèvent d'une décision produit ; toutes ont été validées par l'utilisateur le 2026-12-02 (recommandations retenues telles quelles).

Cible : Doctrine ORM 3.8, DBAL 4.6, MariaDB 11.4 (InnoDB, `utf8mb4`), Symfony 7.4.

## 1. Conventions transverses

| Sujet | Règle |
|---|---|
| Identifiants exposés (`Product`, `Order`, `User`) | `Symfony\Component\Uid\Uuid` généré en **UUIDv7** (`Uuid::v7()` dans le constructeur), type Doctrine `uuid`. Sur MariaDB, le type `uuid` du bridge Symfony est stocké en **`BINARY(16)`** (pas de type GUID natif reconnu par DBAL 4.6). |
| Identifiants internes (`Category`, `Brand`, `OrderItem`) | `int` auto-incrémenté (`INT UNSIGNED AUTO_INCREMENT`) : jamais utilisés seuls dans une URL publique. |
| Montants | `int` en **centimes**, colonne `INT UNSIGNED` (`options: ['unsigned' => true]`), suffixe `InCents`. Aucun `float`, aucun `decimal`. Devise unique : euro, prix **TTC**. |
| Quantités, stock | `int`, `INT UNSIGNED` (un stock négatif provoque une erreur SQL : garde-fou de dernier recours). |
| Dates | `\DateTimeImmutable`, type Doctrine `datetime_immutable`. `createdAt` fixé dans le constructeur, jamais modifiable. |
| Statut de commande | `App\Enum\OrderStatus` (BackedEnum `string`), colonne `VARCHAR(32)` via `enumType` (pas d'`ENUM` SQL natif : ajout d'un état = pas d'`ALTER` de type). |
| Images | Nom de fichier seul en `VARCHAR(255)` ; fichiers dans `public/uploads/products/`. Jamais de BLOB. |
| Nommage SQL | Stratégie `underscore` (déjà configurée) : `priceInCents` → `price_in_cents`. |
| Mots réservés | La table de `Order` s'appelle **`customer_order`** (`ORDER` est réservé en SQL). `user` n'est pas réservé sous MariaDB et reste `user`. |
| Requêtes sur UUID | Toujours passer le paramètre typé : `->setParameter('id', $uuid, UuidType::NAME)` (ou `$uuid->toBinary()`), sinon la comparaison avec `BINARY(16)` échoue silencieusement. |

## 2. Entités

### 2.1 `User` — table `user`

| Champ | Type PHP | Doctrine / SQL | Nullable | Contraintes / remarques |
|---|---|---|---|---|
| `id` | `Uuid` | `uuid` / `BINARY(16)` | non | PK, UUIDv7 généré dans le constructeur |
| `email` | `string` | `string(180)` / `VARCHAR(180)` | non | **unique** ; `#[Assert\Email]`, `#[Assert\NotBlank]` ; stocké en minuscules ; identifiant de connexion |
| `roles` | `list<string>` | `json` / `JSON` (LONGTEXT + CHECK sous MariaDB) | non | `ROLE_USER` ajouté par `getRoles()` (non stocké) ; `ROLE_ADMIN` stocké |
| `password` | `string` | `string(255)` | non | hash uniquement (`password_hashers: auto`) ; le mot de passe en clair ne transite que par un DTO non persisté |
| `firstName` | `string` | `string(100)` | non | **[choix utilisateur]** obligatoire à l'inscription (recommandé) |
| `lastName` | `string` | `string(100)` | non | **[choix utilisateur]** idem |
| `createdAt` | `\DateTimeImmutable` | `datetime_immutable` | non | immuable |

Implémente `UserInterface` et `PasswordAuthenticatedUserInterface`. Pas de `isVerified` à ce stade **[choix utilisateur]** (vérification d'email : ajout ultérieur possible par une simple migration).

### 2.2 `Category` — table `category`

| Champ | Type PHP | Doctrine / SQL | Nullable | Contraintes / remarques |
|---|---|---|---|---|
| `id` | `int` | `integer` auto | non | PK |
| `name` | `string` | `string(100)` | non | `#[Assert\NotBlank]` |
| `slug` | `string` | `string(120)` | non | **unique** ; généré par `AsciiSlugger` à partir du nom |
| `parent` | `?Category` | ManyToOne → `category` | oui | auto-référence ; `onDelete: RESTRICT` ; profondeur limitée à 2 niveaux (validation applicative) |
| `position` | `int` | `smallint` | non | défaut `0`, ordre d'affichage dans le menu |

Exemple d'arborescence : *Clarinettes* (Si bémol, La, basses…), *Saxophones* (soprano, alto, ténor, baryton), *Accessoires* (anches, becs, ligatures, étuis, entretien).

### 2.3 `Brand` — table `brand` **[choix utilisateur]**

| Champ | Type PHP | Doctrine / SQL | Nullable | Contraintes / remarques |
|---|---|---|---|---|
| `id` | `int` | `integer` auto | non | PK |
| `name` | `string` | `string(100)` | non | **unique** |
| `slug` | `string` | `string(120)` | non | **unique** |

Si l'utilisateur écarte la marque comme critère de navigation, supprimer cette entité et la relation `Product.brand` avant la première migration.

### 2.4 `Product` — table `product`

Entité `#[Vich\Uploadable]`, `#[ORM\HasLifecycleCallbacks]`.

| Champ | Type PHP | Doctrine / SQL | Nullable | Contraintes / remarques |
|---|---|---|---|---|
| `id` | `Uuid` | `uuid` / `BINARY(16)` | non | PK, UUIDv7 |
| `name` | `string` | `string(255)` | non | `#[Assert\NotBlank]` |
| `slug` | `string` | `string(255)` | non | **non unique** (cosmétique dans l'URL, l'UUID fait foi) ; recalculé quand `name` change |
| `description` | `?string` | `text` | oui | |
| `priceInCents` | `int` | `integer` unsigned | non | `#[Assert\Positive]` ; prix TTC |
| `stockQuantity` | `int` | `integer` unsigned | non | défaut `0` ; `#[Assert\PositiveOrZero]` ; modifié par le back-office et par l'abonné `completed.pay` |
| `published` | `bool` | `boolean` / `TINYINT(1)` | non | défaut `false` ; seul un produit publié est visible et ajoutable au panier |
| `imageFilename` | `?string` | `string(255)` | oui | rempli par Vich |
| `imageFile` | `?File` | **non mappé** | — | `#[Vich\UploadableField(mapping: 'products', fileNameProperty: 'imageFilename')]` ; le setter met à jour `updatedAt` quand un fichier est fourni |
| `category` | `Category` | ManyToOne → `category` | non | `onDelete: RESTRICT` |
| `brand` | `?Brand` | ManyToOne → `brand` | oui | `onDelete: RESTRICT` ; nullable (accessoires génériques) **[choix utilisateur]** |
| `createdAt` | `\DateTimeImmutable` | `datetime_immutable` | non | immuable |
| `updatedAt` | `\DateTimeImmutable` | `datetime_immutable` | non | initialisé à `createdAt`, mis à jour par `#[ORM\PreUpdate]` et par `setImageFile()` (exigence Vich) |

Pas de colonne `version` (verrou optimiste) : la concurrence sur le stock est gérée par verrou pessimiste (voir §5).

### 2.5 `Order` — table `customer_order`

`#[ORM\HasLifecycleCallbacks]`.

| Champ | Type PHP | Doctrine / SQL | Nullable | Contraintes / remarques |
|---|---|---|---|---|
| `id` | `Uuid` | `uuid` / `BINARY(16)` | non | PK, UUIDv7 ; utilisé dans les URL (`/commande/{id}`, `/paiement/{id}`) |
| `reference` | `string` | `string(20)` | non | **unique** ; numéro lisible pour le client et les emails, format proposé `CMD-AAAAMMJJ-XXXXXX` (6 caractères base32 aléatoires, nouvel essai en cas de collision) **[choix utilisateur : format]** |
| `user` | `User` | ManyToOne → `user` | non | `onDelete: RESTRICT` (une commande est une pièce comptable) |
| `status` | `OrderStatus` | `string(32)` + `enumType` | non | **modifié uniquement par le workflow** (voir §4) |
| `shippingAddress` | `PostalAddress` | `Embedded` (préfixe `shipping_`) | non | snapshot figé à la création |
| `subtotalInCents` | `int` | `integer` unsigned | non | Σ (`unitPriceInCents` × `quantity`) des lignes |
| `shippingCostInCents` | `int` | `integer` unsigned | non | défaut `0` **[choix utilisateur : politique de frais de port]** |
| `totalInCents` | `int` | `integer` unsigned | non | `subtotalInCents + shippingCostInCents` ; montant transmis à la passerelle de paiement |
| `paymentReference` | `?string` | `string(255)` | oui | **unique** ; identifiant de transaction de la passerelle (idempotence des futurs webhooks Stripe) |
| `paidAt` | `?\DateTimeImmutable` | `datetime_immutable` | oui | renseigné lors de la transition `pay` |
| `items` | `Collection<OrderItem>` | OneToMany (`mappedBy: order`) | — | `cascade: ['persist']`, pas d'`orphanRemoval` (lignes immuables) |
| `createdAt` | `\DateTimeImmutable` | `datetime_immutable` | non | immuable |
| `updatedAt` | `\DateTimeImmutable` | `datetime_immutable` | non | `#[ORM\PreUpdate]` |

### 2.6 `PostalAddress` — `#[ORM\Embeddable]` (pas de table)

Colonnes préfixées `shipping_` dans `customer_order`. Classe sans setter (propriétés `readonly`, valeurs passées au constructeur).

| Champ | Type PHP | Doctrine / SQL | Nullable | Contraintes |
|---|---|---|---|---|
| `fullName` | `string` | `string(200)` | non | `NotBlank` |
| `line1` | `string` | `string(255)` | non | `NotBlank` |
| `line2` | `?string` | `string(255)` | oui | |
| `postalCode` | `string` | `string(20)` | non | `NotBlank` (format variable selon le pays : chaîne, pas d'entier) |
| `city` | `string` | `string(100)` | non | `NotBlank` |
| `countryCode` | `string` | `string(2)` fixe / `CHAR(2)` | non | ISO 3166-1 alpha-2, `#[Assert\Choice(['BE', 'NL', 'LU', 'FR'])]` (pays livrés : Benelux + France, choix utilisateur du 2026-12-02) |
| `phone` | `?string` | `string(30)` | oui | utile au transporteur |

Doctrine ORM 3 ne gère pas d'embeddable nullable : toutes les commandes en base ont donc une adresse (cohérent avec l'absence de commande `cart` persistée, §4).

### 2.7 `OrderItem` — table `order_item`

`#[ORM\Entity(readOnly: true)]` : Doctrine insère la ligne puis ignore toute modification ultérieure.

| Champ | Type PHP | Doctrine / SQL | Nullable | Contraintes / remarques |
|---|---|---|---|---|
| `id` | `int` | `integer` auto | non | PK |
| `order` | `Order` | ManyToOne → `customer_order` | non | `inversedBy: items`, `onDelete: CASCADE` |
| `product` | `?Product` | ManyToOne → `product` | oui | `onDelete: SET NULL` ; **lien de traçabilité uniquement** (décrément du stock, statistiques), jamais utilisé pour l'affichage |
| `productName` | `string` | `string(255)` | non | snapshot |
| `productImage` | `?string` | `string(255)` | oui | snapshot de `imageFilename` (un produit peut ne pas avoir d'image) |
| `unitPriceInCents` | `int` | `integer` unsigned | non | snapshot |
| `quantity` | `int` | `integer` unsigned | non | `>= 1` |

Total de ligne : **calculé** par `getLineTotalInCents()` (`unitPriceInCents * quantity`), non stocké (les deux facteurs sont immuables).

## 3. Relations, index et contraintes

| Table | Index / contrainte | Raison |
|---|---|---|
| `user` | `UNIQ email` | connexion, unicité du compte |
| `category` | `UNIQ slug` ; FK `parent_id` RESTRICT | URL `/categorie/{slug}` |
| `brand` | `UNIQ name`, `UNIQ slug` | |
| `product` | FK `category_id` RESTRICT, FK `brand_id` RESTRICT ; `IDX (published, created_at)` | liste du catalogue (produits publiés, plus récents d'abord) |
| `customer_order` | `UNIQ reference`, `UNIQ payment_reference` ; FK `user_id` RESTRICT ; `IDX (user_id, created_at)` ; `IDX status` | « Mes commandes », filtres EasyAdmin, idempotence paiement |
| `order_item` | FK `order_id` CASCADE, FK `product_id` SET NULL ; `UNIQ (order_id, product_id)` | une ligne par produit et par commande (les `NULL` multiples restent autorisés après suppression d'un produit) |
| `messenger_messages` | (générée par la migration) | `MESSENGER_TRANSPORT_DSN=doctrine://default?auto_setup=0` : la table doit être créée par migration ; `make:migration` l'ajoute au diff |

**Cascades Doctrine** : uniquement `Order.items` en `persist`. Aucune `cascade: remove` (les suppressions sont rares et encadrées par les `onDelete` SQL).

**Suppressions** :
- `Product` : possible (les `OrderItem` gardent leur snapshot, `product_id` passe à `NULL`) ; en pratique, préférer `published = false`.
- `Category` / `Brand` : refusée tant que des produits y sont rattachés.
- `User` : refusée s'il a des commandes ; l'anonymisation (RGPD) sera traitée plus tard **[choix utilisateur]**.
- `Order` : jamais supprimée par l'application (annulation = transition `cancel`).

## 4. Statut de commande et workflow `order_process`

- `App\Enum\OrderStatus: string` : `Cart = 'cart'`, `PendingPayment = 'pending_payment'`, `Paid = 'paid'`, `Shipped = 'shipped'`, `Cancelled = 'cancelled'`, `Refunded = 'refunded'`.
- Marking store : `type: method`, `property: status`. Le `MethodMarkingStore` de Symfony 7.4 gère nativement les `BackedEnum` (il détecte le type du premier paramètre du setter et appelle `OrderStatus::from()`).
- Conséquence : `Order` expose **obligatoirement** `public function setStatus(OrderStatus $status, array $context = []): void` (le marking store n'accède qu'aux méthodes ou propriétés publiques ; une propriété `public private(set)` ne fonctionne pas). Cette méthode est annotée `@internal Réservé au marking store du workflow order_process` ; tout autre appel est interdit (revue de code, puis contrôle automatisé à prévoir).
- Le constructeur initialise `status = OrderStatus::Cart` (place initiale du workflow).
- **Aucune commande n'est persistée à l'état `cart`** : le panier vit en session (`CartService`). Au checkout, le service crée l'`Order` en mémoire (état `cart`), ajoute les lignes (snapshot), applique la transition `checkout` (`cart` → `pending_payment`), puis `persist` + `flush` dans une seule transaction.

Transitions proposées (à confirmer à l'étape 9) :

| Transition | De | Vers |
|---|---|---|
| `checkout` | `cart` | `pending_payment` |
| `pay` | `pending_payment` | `paid` |
| `ship` | `paid` | `shipped` |
| `cancel` | `cart`, `pending_payment` | `cancelled` |
| `refund` | `paid`, `shipped` | `refunded` |

## 5. Stock et concurrence (transition `pay`)

Le stock est décrémenté par l'`EventSubscriber` de `workflow.order_process.completed.pay` (CLAUDE.md §4.3). Stratégie : **verrou pessimiste dans une transaction ouverte par le service qui applique `pay`** (ex. `App\Service\OrderPaymentHandler`) :

1. `EntityManager::wrapInTransaction()` ;
2. recharger l'`Order` avec `LockMode::PESSIMISTIC_WRITE` (protège contre le double clic / double webhook : la seconde requête attend puis voit `paid`, et `can('pay')` renvoie `false`) ;
3. verrouiller les `Product` des lignes en `PESSIMISTIC_WRITE`, **triés par identifiant** (ordre constant = pas d'interblocage) ;
4. `workflow->can($order, 'pay')` : un *guard* (`workflow.order_process.guard.pay`) vérifie le stock sur les lignes déjà verrouillées ;
5. `workflow->apply($order, 'pay')` → l'abonné `completed.pay` décrémente `stockQuantity` et demande l'email de confirmation ;
6. `flush` puis `commit`.

L'abonné **suppose** une transaction active (il le vérifie et lève une exception sinon). L'email part par Messenger (`SendEmailMessage` routé vers `async`, transport Doctrine sur la même connexion) : le message est inséré dans la même transaction, donc jamais envoyé si celle-ci est annulée. Un worker `messenger:consume async` est nécessaire pour que l'email arrive dans Mailpit.

Si le stock est insuffisant au moment du paiement (deux clients sur une pièce unique), `pay` est refusée : la commande reste `pending_payment` puis passe en `cancelled` ; avec une vraie passerelle, il faudra déclencher un remboursement (étape ultérieure).

## 6. Règles d'immuabilité

| Élément | Règle | Mise en œuvre |
|---|---|---|
| `OrderItem` | totalement immuable après insertion | `readOnly: true`, constructeur seul (fabrique `OrderItem::fromProduct(Order, Product, int $quantity)`), aucun setter |
| Fichier image d'un `OrderItem` | le fichier référencé par `productImage` ne doit jamais disparaître | mapping Vich `products` : **`delete_on_update: false`** et **`delete_on_remove: false`** ; un futur nettoyage des fichiers orphelins devra ignorer les fichiers cités par `order_item.product_image` |
| `Order` : adresse, totaux, lignes, `reference`, `user`, `createdAt` | figés dès la création | pas de setter ; `Order::addItem()` lève une exception si `status !== Cart` ; totaux recalculés uniquement dans `addItem()` |
| `Order.status` | modifié seulement par le workflow | `setStatus()` public mais `@internal` (cf. §4) |
| `Order.paymentReference`, `paidAt` | écrits une seule fois | méthode `markAsPaid(string $reference, \DateTimeImmutable $at)` appelée par l'abonné `completed.pay`, exception si déjà renseignés |
| `createdAt` (toutes entités) | immuable | constructeur, pas de setter |
| `PostalAddress` | valeur | propriétés `readonly` |

## 7. Diagramme

```mermaid
erDiagram
    USER ||--o{ CUSTOMER_ORDER : "passe"
    CUSTOMER_ORDER ||--|{ ORDER_ITEM : "contient"
    PRODUCT |o--o{ ORDER_ITEM : "trace (SET NULL)"
    CATEGORY ||--o{ PRODUCT : "classe"
    CATEGORY |o--o{ CATEGORY : "parent"
    BRAND |o--o{ PRODUCT : "fabrique"

    USER {
        binary16 id PK "UUIDv7"
        varchar180 email UK
        json roles
        varchar255 password
        varchar100 first_name
        varchar100 last_name
        datetime created_at
    }
    CATEGORY {
        int id PK
        varchar100 name
        varchar120 slug UK
        int parent_id FK "nullable"
        smallint position
    }
    BRAND {
        int id PK
        varchar100 name UK
        varchar120 slug UK
    }
    PRODUCT {
        binary16 id PK "UUIDv7"
        varchar255 name
        varchar255 slug
        text description "nullable"
        int_unsigned price_in_cents
        int_unsigned stock_quantity
        bool published
        varchar255 image_filename "nullable"
        int category_id FK
        int brand_id FK "nullable"
        datetime created_at
        datetime updated_at
    }
    CUSTOMER_ORDER {
        binary16 id PK "UUIDv7"
        varchar20 reference UK
        binary16 user_id FK
        varchar32 status
        varchar200 shipping_full_name
        varchar255 shipping_line1
        varchar255 shipping_line2 "nullable"
        varchar20 shipping_postal_code
        varchar100 shipping_city
        char2 shipping_country_code
        varchar30 shipping_phone "nullable"
        int_unsigned subtotal_in_cents
        int_unsigned shipping_cost_in_cents
        int_unsigned total_in_cents
        varchar255 payment_reference UK "nullable"
        datetime paid_at "nullable"
        datetime created_at
        datetime updated_at
    }
    ORDER_ITEM {
        int id PK
        binary16 order_id FK
        binary16 product_id FK "nullable"
        varchar255 product_name
        varchar255 product_image "nullable"
        int_unsigned unit_price_in_cents
        int_unsigned quantity
    }
```

## 8. Traduction future (anglais, néerlandais)

Non implémentée. Le modèle la facilite :
- les URL produit reposent sur l'UUID, le slug n'est que cosmétique : un slug traduit n'imposera aucune contrainte d'unicité ;
- les textes traduisibles sont limités à `Product.name`, `Product.description`, `Category.name`, `Category.slug` ; ils pourront migrer vers des entités de traduction (`ProductTranslation`, `CategoryTranslation` avec `locale`) sans toucher aux commandes ;
- `OrderItem.productName` reste figé dans la langue de l'achat (comportement voulu pour une archive) ; une colonne `locale` sur `Order` (langue des emails) pourra être ajoutée à ce moment-là.
