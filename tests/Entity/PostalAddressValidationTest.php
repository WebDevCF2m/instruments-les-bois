<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\PostalAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PostalAddressValidationTest extends TestCase
{
    private ValidatorInterface $validateur;

    protected function setUp(): void
    {
        $this->validateur = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function paysAcceptes(): iterable
    {
        yield 'Belgique' => ['BE'];
        yield 'Pays-Bas' => ['NL'];
        yield 'Luxembourg' => ['LU'];
        yield 'France' => ['FR'];
    }

    #[DataProvider('paysAcceptes')]
    public function testPaysDeLivraisonAcceptes(string $pays): void
    {
        $violations = $this->validateur->validate(self::creerAdresse($pays));

        self::assertCount(0, $violations, "Le pays $pays doit être accepté.");
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function paysRefuses(): iterable
    {
        yield 'Allemagne' => ['DE'];
        yield 'Suisse' => ['CH'];
        yield 'minuscules' => ['be'];
        yield 'vide' => [''];
    }

    #[DataProvider('paysRefuses')]
    public function testPaysDeLivraisonRefuses(string $pays): void
    {
        $violations = $this->validateur->validate(self::creerAdresse($pays));

        self::assertCount(1, $violations, "Le pays « $pays » doit être refusé.");
        self::assertSame('countryCode', $violations[0]->getPropertyPath());
        self::assertStringContainsString('Belgique', (string) $violations[0]->getMessage());
    }

    public function testChampsObligatoiresVidesSontRefuses(): void
    {
        $adresse = new PostalAddress('', '', '', '', 'BE');

        $violations = $this->validateur->validate($adresse);

        self::assertCount(4, $violations, 'Nom, adresse, code postal et ville sont obligatoires.');
    }

    private static function creerAdresse(string $pays): PostalAddress
    {
        return new PostalAddress('Élodie Peeters', 'Rue de la Musique 12', '1000', 'Bruxelles', $pays);
    }
}
