<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\OrderItem;
use PHPUnit\Framework\TestCase;

final class OrderItemTest extends TestCase
{
    public function testFromProductCopieLeSnapshotDuProduit(): void
    {
        $commande = OrderTest::creerCommande();
        $produit = OrderTest::creerProduit('Clarinette Si♭ Tosca', 649000, 'demo-tosca.png');

        $ligne = OrderItem::fromProduct($commande, $produit, 1);

        self::assertSame('Clarinette Si♭ Tosca', $ligne->getProductName());
        self::assertSame('demo-tosca.png', $ligne->getProductImage());
        self::assertSame(649000, $ligne->getUnitPriceInCents());
        self::assertSame($produit, $ligne->getProduct(), 'Le lien vers le produit sert à la traçabilité.');
        self::assertSame($commande, $ligne->getOrder());
    }

    public function testSnapshotResteFigeQuandLeProduitChangeEnsuite(): void
    {
        $commande = OrderTest::creerCommande();
        $produit = OrderTest::creerProduit('Bec B45', 9200, 'ancienne-image.png');
        $ligne = OrderItem::fromProduct($commande, $produit, 2);

        $produit->setName('Bec B45 édition limitée')
            ->setPriceInCents(15000)
            ->setImageFilename('nouvelle-image.png');

        self::assertSame('Bec B45', $ligne->getProductName(), 'Le nom archivé ne doit pas suivre le produit.');
        self::assertSame(9200, $ligne->getUnitPriceInCents(), 'Le prix archivé ne doit pas suivre le produit.');
        self::assertSame('ancienne-image.png', $ligne->getProductImage(), "L'image archivée ne doit pas suivre le produit.");
        self::assertSame(18400, $ligne->getLineTotalInCents(), 'Le total de ligne reste calculé avec le prix archivé.');
        self::assertSame(18400, $commande->getSubtotalInCents(), 'Le sous-total de la commande reste inchangé.');
    }

    public function testSnapshotAcceptePasDImage(): void
    {
        $ligne = OrderItem::fromProduct(OrderTest::creerCommande(), OrderTest::creerProduit('Graisse de liège', 590), 1);

        self::assertNull($ligne->getProductImage(), "Un produit sans image donne une ligne sans image.");
    }

    public function testTotalDeLigneEstPrixUnitaireFoisQuantite(): void
    {
        $ligne = OrderItem::fromProduct(OrderTest::creerCommande(), OrderTest::creerProduit('Anches V12', 4399), 7);

        self::assertSame(30793, $ligne->getLineTotalInCents(), '7 x 4399 centimes = 30793 centimes.');
        self::assertSame(7, $ligne->getQuantity());
    }

    public function testFromProductRefuseUneQuantiteInferieureAUn(): void
    {
        $commande = OrderTest::creerCommande();

        $this->expectException(\InvalidArgumentException::class);

        OrderItem::fromProduct($commande, OrderTest::creerProduit('Bec B45', 9200), 0);
    }

    public function testUneQuantiteRefuseeNAjouteAucuneLigneALaCommande(): void
    {
        $commande = OrderTest::creerCommande();

        try {
            OrderItem::fromProduct($commande, OrderTest::creerProduit('Bec B45', 9200), -1);
        } catch (\InvalidArgumentException) {
            // attendu
        }

        self::assertCount(0, $commande->getItems());
        self::assertSame(0, $commande->getSubtotalInCents());
    }
}
