<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\PostalAddress;
use App\Entity\Product;
use App\Entity\User;
use App\Enum\OrderStatus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\UuidV7;

final class OrderTest extends TestCase
{
    public function testAddItemCalculeSousTotalEtTotalEnCentimes(): void
    {
        $commande = self::creerCommande(shippingCostInCents: 990);

        OrderItem::fromProduct($commande, self::creerProduit('Bec B45', 9200), 2);
        OrderItem::fromProduct($commande, self::creerProduit('Anches V12', 4399), 3);

        // 2 x 9200 + 3 x 4399 = 18400 + 13197 = 31597 ; total = 31597 + 990 frais de port
        self::assertSame(31597, $commande->getSubtotalInCents(), 'Le sous-total doit être la somme exacte des lignes, en centimes.');
        self::assertSame(32587, $commande->getTotalInCents(), 'Le total doit être le sous-total plus les frais de port.');
        self::assertCount(2, $commande->getItems(), 'La commande doit contenir deux lignes.');
    }

    public function testTotalDUneCommandeVideEgaleLesFraisDePort(): void
    {
        $commande = self::creerCommande(shippingCostInCents: 590);

        self::assertSame(0, $commande->getSubtotalInCents(), 'Un panier vide a un sous-total nul.');
        self::assertSame(590, $commande->getTotalInCents(), 'Le total initial correspond aux frais de port.');
    }

    public function testTotauxRestentDesEntiersSansArrondiFlottant(): void
    {
        $commande = self::creerCommande();
        // Cas classique d'erreur flottante : 3 x 0,10 EUR vaut 0,30000000000000004 en flottant.
        OrderItem::fromProduct($commande, self::creerProduit('Graisse de liège', 10), 3);

        self::assertSame(30, $commande->getSubtotalInCents(), 'Aucun arrondi flottant ne doit apparaître.');
        self::assertIsInt($commande->getTotalInCents());
    }

    public function testAddItemRefuseHorsStatutPanier(): void
    {
        $commande = self::creerCommande();
        // Cas particulier : la transition `pay` du workflow n'existe pas encore (étape 9).
        // setStatus() est utilisé ici uniquement pour placer la commande dans l'état voulu.
        $commande->setStatus(OrderStatus::PendingPayment);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('état « cart »');

        OrderItem::fromProduct($commande, self::creerProduit('Bec B45', 9200), 1);
    }

    public function testAddItemRefuseUnProduitEnDouble(): void
    {
        $commande = self::creerCommande();
        $produit = self::creerProduit('Bec B45', 9200);
        OrderItem::fromProduct($commande, $produit, 1);

        try {
            OrderItem::fromProduct($commande, $produit, 2);
            self::fail('Le doublon de produit aurait dû être refusé.');
        } catch (\LogicException $e) {
            self::assertStringContainsString('déjà', $e->getMessage());
        }

        self::assertSame(9200, $commande->getSubtotalInCents(), 'Le doublon refusé ne doit pas modifier le sous-total.');
        self::assertCount(1, $commande->getItems());
    }

    public function testAddItemRefuseUneLigneDUneAutreCommande(): void
    {
        $commandeA = self::creerCommande();
        $commandeB = self::creerCommande();
        $ligne = OrderItem::fromProduct($commandeA, self::creerProduit('Bec B45', 9200), 1);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('autre commande');

        $commandeB->addItem($ligne);
    }

    public function testAddItemIgnoreSilencieusementUneLigneDejaPresente(): void
    {
        $commande = self::creerCommande();
        $ligne = OrderItem::fromProduct($commande, self::creerProduit('Bec B45', 9200), 1);

        $commande->addItem($ligne);

        self::assertCount(1, $commande->getItems(), 'Ré-ajouter la même ligne ne doit pas la dupliquer.');
        self::assertSame(9200, $commande->getSubtotalInCents(), 'Le sous-total ne doit pas être compté deux fois.');
    }

    public function testMarkAsPaidEnregistreLePaiementUneSeuleFois(): void
    {
        $commande = self::creerCommande();
        $date = new \DateTimeImmutable('2026-12-02 10:00:00');

        $commande->markAsPaid('FAKE-PAY-001', $date);

        self::assertSame('FAKE-PAY-001', $commande->getPaymentReference());
        self::assertSame($date, $commande->getPaidAt());

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('déjà marquée comme payée');

        $commande->markAsPaid('FAKE-PAY-002', new \DateTimeImmutable());
    }

    public function testMarkAsPaidConserveLaPremiereReferenceApresUneSecondeTentative(): void
    {
        $commande = self::creerCommande();
        $commande->markAsPaid('FAKE-PAY-001', new \DateTimeImmutable('2026-12-02 10:00:00'));

        try {
            $commande->markAsPaid('FAKE-PAY-002', new \DateTimeImmutable());
        } catch (\LogicException) {
            // attendu
        }

        self::assertSame('FAKE-PAY-001', $commande->getPaymentReference(), 'La référence de paiement ne doit pas être écrasée.');
    }

    public function testGenererReferenceRespecteLeFormat(): void
    {
        $reference = Order::genererReference(new \DateTimeImmutable('2026-12-02'));

        self::assertMatchesRegularExpression('/^CMD-20261202-[A-Z2-7]{6}$/', $reference, 'Format attendu : CMD-AAAAMMJJ-XXXXXX.');
    }

    public function testLeConstructeurGenereUneReferenceEtUnUuidV7(): void
    {
        $commande = self::creerCommande();

        self::assertMatchesRegularExpression('/^CMD-\d{8}-[A-Z2-7]{6}$/', $commande->getReference());
        self::assertInstanceOf(UuidV7::class, $commande->getId(), "L'identifiant doit être un UUIDv7.");
        self::assertSame(OrderStatus::Cart, $commande->getStatus(), 'Une nouvelle commande est un panier.');
    }

    public static function creerCommande(int $shippingCostInCents = 0): Order
    {
        $client = new User('client@example.com', 'Élodie', 'Peeters');
        $adresse = new PostalAddress('Élodie Peeters', 'Rue de la Musique 12', '1000', 'Bruxelles', 'BE');

        return new Order($client, $adresse, $shippingCostInCents);
    }

    public static function creerProduit(string $nom, int $prixEnCentimes, ?string $image = null): Product
    {
        return (new Product())
            ->setName($nom)
            ->setPriceInCents($prixEnCentimes)
            ->setImageFilename($image)
            ->setStockQuantity(5);
    }
}
