<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Adresse postale (objet valeur immuable), intégrée à `customer_order` avec le préfixe `shipping_`.
 */
#[ORM\Embeddable]
class PostalAddress
{
    public function __construct(
        #[ORM\Column(length: 200)]
        #[Assert\NotBlank(message: 'Le nom complet est obligatoire.')]
        #[Assert\Length(max: 200)]
        public readonly string $fullName,

        #[ORM\Column(length: 255)]
        #[Assert\NotBlank(message: "L'adresse est obligatoire.")]
        #[Assert\Length(max: 255)]
        public readonly string $line1,

        #[ORM\Column(length: 20)]
        #[Assert\NotBlank(message: 'Le code postal est obligatoire.')]
        #[Assert\Length(max: 20)]
        public readonly string $postalCode,

        #[ORM\Column(length: 100)]
        #[Assert\NotBlank(message: 'La ville est obligatoire.')]
        #[Assert\Length(max: 100)]
        public readonly string $city,

        #[ORM\Column(length: 2, options: ['fixed' => true])]
        #[Assert\Choice(choices: ['BE', 'NL', 'LU', 'FR'], message: 'Nous livrons uniquement en Belgique, aux Pays-Bas, au Luxembourg et en France.')]
        public readonly string $countryCode,

        #[ORM\Column(length: 255, nullable: true)]
        #[Assert\Length(max: 255)]
        public readonly ?string $line2 = null,

        #[ORM\Column(length: 30, nullable: true)]
        #[Assert\Length(max: 30)]
        public readonly ?string $phone = null,
    ) {
    }
}
