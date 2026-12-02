<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\Product;
use App\Entity\User;
use App\Factory\BrandFactory;
use App\Factory\CategoryFactory;
use App\Factory\ProductFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\UuidV7;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Nécessite la base `app_test` (voir compte rendu : droits MariaDB de l'utilisateur `app`).
 */
final class PersistanceModeleTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    public function testProduitEstPersisteAvecCategorieMarqueEtUuidV7(): void
    {
        $categorie = CategoryFactory::createOne(['name' => 'Becs']);
        $marque = BrandFactory::createOne(['name' => 'Vandoren']);

        $produit = ProductFactory::createOne([
            'name' => 'Bec clarinette Si♭ B45',
            'priceInCents' => 9200,
            'category' => $categorie,
            'brand' => $marque,
        ]);
        $id = $produit->getId();

        self::getContainer()->get('doctrine')->getManager()->clear();
        $relu = self::getContainer()->get('doctrine')->getRepository(Product::class)->find($id);

        self::assertInstanceOf(UuidV7::class, $id, 'Un produit a un identifiant UUIDv7.');
        self::assertNotNull($relu, 'Le produit doit pouvoir être relu depuis la base.');
        self::assertSame(9200, $relu->getPriceInCents(), 'Le prix est relu en centimes entiers.');
        self::assertSame('Becs', $relu->getCategory()?->getName());
        self::assertSame('Vandoren', $relu->getBrand()?->getName());
        self::assertSame('bec-clarinette-sib-b45', $relu->getSlug(), 'Le slug doit être recalculé par setName().');
    }

    public function testMotDePasseDesUtilisateursEstHache(): void
    {
        $admin = UserFactory::new()->admin()->create();

        self::assertNotSame(UserFactory::MOT_DE_PASSE_DEV, $admin->getPassword(), 'Le mot de passe ne doit jamais être stocké en clair.');
        self::assertContains('ROLE_ADMIN', $admin->getRoles());

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($admin, UserFactory::MOT_DE_PASSE_DEV), 'Le mot de passe de dev doit être valide.');
        self::assertInstanceOf(User::class, $admin);
    }

    public function testEmailsDesClientsAleatoiresSontUniques(): void
    {
        UserFactory::createMany(10);

        self::assertSame(10, UserFactory::count());
    }
}
