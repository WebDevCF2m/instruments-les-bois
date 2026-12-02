<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\DataFixtures\DemoImageGenerator;
use App\Factory\BrandFactory;
use App\Factory\CategoryFactory;
use App\Factory\ProductFactory;
use App\Factory\UserFactory;
use App\Story\AppStory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Smoke test : la story de démonstration se charge sans erreur et produit des données cohérentes.
 * Nécessite la base `app_test`.
 */
final class AppStoryTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    protected function tearDown(): void
    {
        // Supprime les images « demo- » générées pendant le test.
        self::getContainer()->get(DemoImageGenerator::class)->purger();

        parent::tearDown();
    }

    public function testLaStoryDeDemoSeChargeEtCreeDesDonneesCoherentes(): void
    {
        AppStory::load();

        self::assertSame(12, UserFactory::count(), 'admin + client + 10 clients aléatoires.');
        self::assertCount(1, UserFactory::findBy(['email' => 'admin@example.com']));
        self::assertCount(1, UserFactory::findBy(['email' => 'client@example.com']));
        self::assertSame(15, CategoryFactory::count(), '7 catégories racines + 8 sous-catégories.');
        self::assertSame(9, BrandFactory::count());
        self::assertGreaterThan(40, ProductFactory::count());
    }

    public function testLesProduitsDeDemoRespectentLesInvariantsMetier(): void
    {
        AppStory::load();

        foreach (ProductFactory::all() as $produit) {
            self::assertGreaterThan(0, $produit->getPriceInCents(), $produit->getName().' : prix en centimes strictement positif.');
            self::assertGreaterThanOrEqual(0, $produit->getStockQuantity());
            self::assertNotNull($produit->getImageFilename(), $produit->getName().' : image de démo attendue.');
            self::assertNotNull($produit->getCategory());
        }
        self::assertNotEmpty(ProductFactory::findBy(['published' => false]), 'Une partie du catalogue doit être non publiée.');
    }
}
