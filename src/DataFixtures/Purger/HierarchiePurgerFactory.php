<?php

declare(strict_types=1);

namespace App\DataFixtures\Purger;

use Doctrine\Bundle\FixturesBundle\Purger\ORMPurgerFactory;
use Doctrine\Bundle\FixturesBundle\Purger\PurgerFactory;
use Doctrine\Common\DataFixtures\Purger\ORMPurgerInterface;
use Doctrine\Common\DataFixtures\Purger\PurgerInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Purge par défaut de `doctrine:fixtures:load`, compatible avec la hiérarchie des catégories.
 *
 * `category.parent_id` est une clé étrangère auto-référente en RESTRICT : le DELETE de l'ORMPurger
 * échoue tant que des sous-catégories pointent vers leur parent. On détache donc d'abord les parents.
 *
 * @implements PurgerFactory<PurgerInterface>
 */
final class HierarchiePurgerFactory implements PurgerFactory
{
    public function createForEntityManager(
        ?string $emName,
        EntityManagerInterface $em,
        array $excluded = [],
        bool $purgeWithTruncate = false,
    ): PurgerInterface {
        $interne = (new ORMPurgerFactory())->createForEntityManager($emName, $em, $excluded, $purgeWithTruncate);

        return new class($em, $interne) implements ORMPurgerInterface {
            public function __construct(
                private EntityManagerInterface $em,
                private readonly ORMPurgerInterface $interne,
            ) {
            }

            public function setEntityManager(EntityManagerInterface $em): void
            {
                $this->em = $em;
                $this->interne->setEntityManager($em);
            }

            public function purge(): void
            {
                $this->em->getConnection()->executeStatement('UPDATE category SET parent_id = NULL');
                $this->interne->purge();
            }
        };
    }
}
