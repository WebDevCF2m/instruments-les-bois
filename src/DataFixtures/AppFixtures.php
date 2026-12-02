<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Story\AppStory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Point d'entrée de `doctrine:fixtures:load` : charge la story de démonstration.
 */
class AppFixtures extends Fixture
{
    public function __construct(private readonly DemoImageGenerator $imageGenerator)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // Supprime les anciennes images générées avant d'en créer de nouvelles.
        $this->imageGenerator->purger();

        AppStory::load();
    }
}
