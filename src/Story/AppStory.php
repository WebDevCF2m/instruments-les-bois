<?php

declare(strict_types=1);

namespace App\Story;

use App\DataFixtures\DemoImageGenerator;
use App\Entity\Brand;
use App\Entity\Category;
use App\Factory\BrandFactory;
use App\Factory\CategoryFactory;
use App\Factory\ProductFactory;
use App\Factory\UserFactory;
use Zenstruck\Foundry\Attribute\AsFixture;
use Zenstruck\Foundry\Story;

/**
 * Données de démonstration : boutique de bois à anche simple (clarinettes, saxophones, accessoires).
 *
 * Réutilisée par les tests (smoke test) et par `doctrine:fixtures:load` (via AppFixtures).
 * Aucune commande n'est créée ici : le workflow `order_process` n'existe pas encore (étape 9) et
 * le statut d'une commande ne se modifie jamais directement.
 * Tous les montants sont des centimes (`int`).
 */
#[AsFixture(name: 'main')]
final class AppStory extends Story
{
    /** Catégories racines : slug => [nom, position, couleur de l'image de substitution]. */
    private const RACINES = [
        'clarinettes' => ['Clarinettes', 1, '5B3A29'],
        'saxophones' => ['Saxophones', 2, '8A6D1F'],
        'becs' => ['Becs', 3, '2F4F6F'],
        'anches' => ['Anches', 4, '6B7A2F'],
        'ligatures' => ['Ligatures', 5, '6F2F4F'],
        'etuis' => ['Étuis', 6, '3F3F3F'],
        'entretien' => ['Entretien', 7, '2F6F5F'],
    ];

    /** Sous-catégories : slug => [nom, slug du parent, position]. */
    private const SOUS_CATEGORIES = [
        'clarinettes-si-bemol' => ['Clarinettes Si♭', 'clarinettes', 1],
        'clarinettes-la' => ['Clarinettes La', 'clarinettes', 2],
        'clarinettes-basses' => ['Clarinettes basses', 'clarinettes', 3],
        'clarinettes-mi-bemol' => ['Clarinettes Mi♭', 'clarinettes', 4],
        'saxophones-soprano' => ['Saxophones soprano', 'saxophones', 1],
        'saxophones-alto' => ['Saxophones alto', 'saxophones', 2],
        'saxophones-tenor' => ['Saxophones ténor', 'saxophones', 3],
        'saxophones-baryton' => ['Saxophones baryton', 'saxophones', 4],
    ];

    private const MARQUES = [
        'Buffet Crampon', 'Selmer', 'Yamaha', 'Yanagisawa', 'Vandoren',
        "D'Addario Woodwinds", 'Rico', 'Backun', 'BG France',
    ];

    /**
     * Produits : [nom, marque, slug de catégorie, prix en centimes, stock, publié].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: int, 4: int, 5: bool}>
     */
    private const PRODUITS = [
        ['Clarinette Si♭ Tosca', 'Buffet Crampon', 'clarinettes-si-bemol', 649000, 1, true],
        ['Clarinette Si♭ R13 Prestige', 'Buffet Crampon', 'clarinettes-si-bemol', 359000, 2, true],
        ['Clarinette Si♭ YCL-CSVR', 'Yamaha', 'clarinettes-si-bemol', 429000, 3, true],
        ['Clarinette Si♭ YCL-255 d\'étude', 'Yamaha', 'clarinettes-si-bemol', 69000, 8, true],
        ['Clarinette Si♭ Privilège', 'Selmer', 'clarinettes-si-bemol', 520000, 1, true],
        ['Clarinette Si♭ Q Series', 'Backun', 'clarinettes-si-bemol', 750000, 1, true],
        ['Clarinette Si♭ Signature', 'Selmer', 'clarinettes-si-bemol', 389000, 0, false],
        ['Clarinette La R13', 'Buffet Crampon', 'clarinettes-la', 389000, 1, true],
        ['Clarinette La YCL-CSVR', 'Yamaha', 'clarinettes-la', 459000, 2, true],
        ['Clarinette La Privilège', 'Selmer', 'clarinettes-la', 549000, 1, false],
        ['Clarinette basse Prestige', 'Buffet Crampon', 'clarinettes-basses', 780000, 1, true],
        ['Clarinette basse YCL-221II', 'Yamaha', 'clarinettes-basses', 329000, 2, true],
        ['Clarinette basse Privilège', 'Selmer', 'clarinettes-basses', 799000, 0, false],
        ['Clarinette Mi♭ RC', 'Buffet Crampon', 'clarinettes-mi-bemol', 290000, 2, true],
        ['Clarinette Mi♭ YCL-681II', 'Yamaha', 'clarinettes-mi-bemol', 235000, 1, true],
        ['Saxophone soprano droit S-WO10', 'Yanagisawa', 'saxophones-soprano', 330000, 2, true],
        ['Saxophone soprano YSS-475II', 'Yamaha', 'saxophones-soprano', 265000, 3, true],
        ['Saxophone soprano Série III', 'Selmer', 'saxophones-soprano', 449000, 1, true],
        ['Saxophone alto A-WO20 Elite', 'Yanagisawa', 'saxophones-alto', 549000, 2, true],
        ['Saxophone alto YAS-62', 'Yamaha', 'saxophones-alto', 298000, 4, true],
        ['Saxophone alto YAS-280 d\'étude', 'Yamaha', 'saxophones-alto', 139000, 6, true],
        ['Saxophone alto Supreme', 'Selmer', 'saxophones-alto', 790000, 1, true],
        ['Saxophone alto Série III', 'Selmer', 'saxophones-alto', 489000, 2, false],
        ['Saxophone ténor Série III', 'Selmer', 'saxophones-tenor', 690000, 1, true],
        ['Saxophone ténor T-WO20', 'Yanagisawa', 'saxophones-tenor', 710000, 1, true],
        ['Saxophone ténor YTS-62', 'Yamaha', 'saxophones-tenor', 349000, 3, true],
        ['Saxophone baryton B-WO10', 'Yanagisawa', 'saxophones-baryton', 890000, 1, true],
        ['Saxophone baryton YBS-62', 'Yamaha', 'saxophones-baryton', 899000, 1, false],
        ['Bec clarinette Si♭ B45', 'Vandoren', 'becs', 9200, 10, true],
        ['Bec saxophone ténor V16 T7', 'Vandoren', 'becs', 27500, 5, true],
        ['Bec saxophone alto Optimum AL3', 'Vandoren', 'becs', 12900, 7, true],
        ['Bec saxophone alto Concept', 'Selmer', 'becs', 15000, 4, true],
        ['Bec saxophone alto en métal', 'Yanagisawa', 'becs', 38000, 2, true],
        ['Bec clarinette Si♭ Protocol', 'Backun', 'becs', 32000, 2, true],
        ['Bec saxophone alto Graftonite A3', 'Rico', 'becs', 8000, 12, true],
        ['Bec clarinette Si♭ Reserve Evolution', "D'Addario Woodwinds", 'becs', 25000, 0, false],
        ['Anches clarinette Si♭ 56 Rue Lepic force 3, boîte de 10', 'Vandoren', 'anches', 3900, 20, true],
        ['Anches saxophone alto V12 force 3, boîte de 10', 'Vandoren', 'anches', 4400, 25, true],
        ['Anches clarinette Si♭ Traditionnelles force 3, boîte de 10', 'Vandoren', 'anches', 3400, 30, true],
        ['Anches clarinette Si♭ Royal force 2,5, boîte de 10', 'Rico', 'anches', 2500, 18, true],
        ['Anches saxophone ténor Reserve Classic force 3, boîte de 5', "D'Addario Woodwinds", 'anches', 4500, 12, true],
        ['Anches saxophone alto Select Jazz force 3, boîte de 10', 'Rico', 'anches', 3400, 0, false],
        ['Ligature clarinette Si♭ Tradition', 'BG France', 'ligatures', 6500, 9, true],
        ['Ligature saxophone ténor Optimum', 'Vandoren', 'ligatures', 7900, 6, true],
        ['Ligature saxophone alto M|O', 'Vandoren', 'ligatures', 10500, 5, true],
        ['Étui rigide pour saxophone alto', 'Yamaha', 'etuis', 15900, 6, true],
        ['Étui double clarinettes Si♭/La', 'BG France', 'etuis', 21900, 3, true],
        ['Étui clarinette Si♭ simple', 'Buffet Crampon', 'etuis', 14500, 5, true],
        ['Écouvillon microfibre saxophone alto', 'BG France', 'entretien', 1900, 25, true],
        ['Graisse de liège', 'Vandoren', 'entretien', 590, 40, true],
        ['Kit d\'entretien saxophone', 'Yamaha', 'entretien', 3400, 10, true],
        ['Huile pour mécanisme', 'Buffet Crampon', 'entretien', 1290, 0, false],
    ];

    /** Phrases de description par famille de produits (choisies de façon déterministe). */
    private const DESCRIPTIONS = [
        'clarinettes' => [
            'Corps en grenadille sélectionnée, sonorité ronde et chaleureuse, justesse remarquable sur tout le registre.',
            'Mécanique argentée précise et confortable, réglée à la main en atelier avant expédition.',
            'Un instrument pensé pour les clarinettistes exigeants, de l\'orchestre à la musique de chambre.',
        ],
        'saxophones' => [
            'Corps en laiton, vernis or lacqué, projection puissante et timbre équilibré dans tous les registres.',
            'Mécanique ergonomique et tampons de qualité, réponse immédiate dans les nuances les plus douces.',
            'Livré avec son étui rigide ; idéal pour le jazz, la musique classique et les ensembles.',
        ],
        'becs' => [
            'Table et chambre usinées avec précision pour une émission facile et une sonorité riche en harmoniques.',
            'Chaque bec est contrôlé à l\'unité ; l\'ouverture indiquée correspond à la mesure réelle.',
        ],
        'anches' => [
            'Cannes sélectionnées et coupées avec régularité pour une réponse constante d\'une anche à l\'autre.',
            'Conditionnement hermétique pour préserver l\'humidité et la souplesse jusqu\'à l\'utilisation.',
        ],
        'ligatures' => [
            'Serrage uniforme de l\'anche pour libérer la vibration et affiner l\'attaque.',
            'Fabrication soignée, livrée avec son capuchon de protection.',
        ],
        'etuis' => [
            'Coque rigide, intérieur moulé et doublé de velours pour protéger l\'instrument pendant les déplacements.',
            'Compartiments pour anches, becs et accessoires ; poignée et bretelles confortables.',
        ],
        'entretien' => [
            'Entretien régulier recommandé après chaque séance pour préserver l\'instrument.',
            'Produit adapté aux bois, aux tampons et aux mécanismes ; usage simple et sans résidu.',
        ],
    ];

    public function __construct(private readonly DemoImageGenerator $imageGenerator)
    {
    }

    public function build(): void
    {
        $this->creerUtilisateurs();

        $categories = $this->creerCategories();
        $marques = $this->creerMarques();
        $this->creerProduits($categories, $marques);
    }

    private function creerUtilisateurs(): void
    {
        $this->addState('admin', UserFactory::new()->admin()->create());
        $this->addState('client', UserFactory::createOne([
            'email' => 'client@example.com',
            'firstName' => 'Élodie',
            'lastName' => 'Peeters',
        ]));

        UserFactory::createMany(10);
    }

    /**
     * @return array<string, Category> catégories indexées par slug
     */
    private function creerCategories(): array
    {
        $categories = [];
        foreach (self::RACINES as $slug => [$nom, $position]) {
            $categories[$slug] = CategoryFactory::createOne([
                'name' => $nom,
                'slug' => $slug,
                'position' => $position,
            ]);
        }
        foreach (self::SOUS_CATEGORIES as $slug => [$nom, $parent, $position]) {
            $categories[$slug] = CategoryFactory::new()->sousCategorieDe($categories[$parent])->create([
                'name' => $nom,
                'slug' => $slug,
                'position' => $position,
            ]);
        }

        return $categories;
    }

    /**
     * @return array<string, Brand> marques indexées par nom
     */
    private function creerMarques(): array
    {
        $marques = [];
        foreach (self::MARQUES as $nom) {
            $marques[$nom] = BrandFactory::createOne(['name' => $nom]);
        }

        return $marques;
    }

    /**
     * @param array<string, Category> $categories
     * @param array<string, Brand>    $marques
     */
    private function creerProduits(array $categories, array $marques): void
    {
        foreach (self::PRODUITS as $index => [$nom, $marque, $slugCategorie, $prix, $stock, $publie]) {
            $racine = self::SOUS_CATEGORIES[$slugCategorie][1] ?? $slugCategorie;
            $phrases = self::DESCRIPTIONS[$racine];
            $description = \sprintf('%s, signé %s. %s', $nom, $marque, $phrases[$index % \count($phrases)]);

            $produit = ProductFactory::createOne([
                'name' => $nom,
                'description' => $description,
                'priceInCents' => $prix,
                'stockQuantity' => $stock,
                'published' => $publie,
                'category' => $categories[$slugCategorie],
                'brand' => $marques[$marque],
                'imageFilename' => $this->imageGenerator->generer(
                    $nom,
                    $marque,
                    self::RACINES[$racine][2],
                    $categories[$slugCategorie]->getSlug().'-'.$index,
                ),
            ]);
            $this->addToPool('produits', $produit);
        }
    }
}
