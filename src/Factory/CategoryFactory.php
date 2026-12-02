<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Category;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Category>
 */
final class CategoryFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Category::class;
    }

    protected function defaults(): array
    {
        return [
            'name' => self::faker()->unique()->words(2, true),
        ];
    }

    /** Sous-catégorie rattachée à une catégorie racine (2 niveaux maximum). */
    public function sousCategorieDe(Category $parent): static
    {
        return $this->with(['parent' => $parent]);
    }
}
