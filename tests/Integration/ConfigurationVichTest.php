<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Garde-fou : l'image archivée dans OrderItem::$productImage ne doit jamais devenir orpheline.
 *
 * Le remplacement réel d'une image via Vich (UploadHandler) nécessite l'infrastructure de
 * téléversement complète ; on vérifie donc la configuration qui garantit la survie du fichier.
 */
final class ConfigurationVichTest extends KernelTestCase
{
    public function testLeMappingProductsConserveLesFichiersAuRemplacementEtALaSuppression(): void
    {
        self::bootKernel();

        /** @var array<string, array<string, mixed>> $mappings */
        $mappings = self::getContainer()->getParameter('vich_uploader.mappings');

        self::assertArrayHasKey('products', $mappings, 'Le mapping « products » doit exister.');
        self::assertFalse(
            $mappings['products']['delete_on_update'],
            "delete_on_update doit être false : l'ancienne image reste disponible pour les OrderItem.",
        );
        self::assertFalse(
            $mappings['products']['delete_on_remove'],
            "delete_on_remove doit être false : l'image reste disponible pour l'historique des commandes.",
        );
    }
}
