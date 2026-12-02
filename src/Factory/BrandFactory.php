<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Brand;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Brand>
 */
final class BrandFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Brand::class;
    }

    protected function defaults(): array
    {
        return [
            'name' => self::faker()->unique()->company(),
        ];
    }
}
