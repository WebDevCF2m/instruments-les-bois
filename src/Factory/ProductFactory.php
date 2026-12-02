<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Product;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Montants en centimes (`int`) : jamais de flottant.
 *
 * @extends PersistentObjectFactory<Product>
 */
final class ProductFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Product::class;
    }

    protected function defaults(): array
    {
        return [
            'name' => 'Produit '.self::faker()->unique()->bothify('??-####'),
            'description' => self::faker()->sentence(12),
            'priceInCents' => self::faker()->numberBetween(2500, 90000),
            'stockQuantity' => self::faker()->numberBetween(0, 15),
            'published' => true,
            'category' => CategoryFactory::new(),
            'brand' => BrandFactory::new(),
        ];
    }

    public function nonPublie(): static
    {
        return $this->with(['published' => false]);
    }

    public function enStock(int $quantite): static
    {
        return $this->with(['stockQuantity' => $quantite]);
    }
}
