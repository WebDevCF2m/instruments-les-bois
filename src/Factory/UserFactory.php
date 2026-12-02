<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Mot de passe de développement : « password » (haché via le hasher de l'application).
 *
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    public const MOT_DE_PASSE_DEV = 'password';

    private const PRENOMS = [
        'Élodie', 'Julien', 'Camille', 'Thomas', 'Sophie', 'Maxime', 'Charlotte', 'Antoine',
        'Lotte', 'Pieter', 'Jan', 'Femke', 'Sven', 'Anke', 'Joris', 'Marieke', 'Luc', 'Nathalie',
    ];

    private const NOMS = [
        'Dupont', 'Lambert', 'Martin', 'Peeters', 'Janssens', 'Maes', 'Jacobs', 'Willems',
        'De Smet', 'Van den Berg', 'De Vries', 'Bakker', 'Leclercq', 'Dubois', 'Wouters', 'Claes',
    ];

    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
        parent::__construct();
    }

    public static function class(): string
    {
        return User::class;
    }

    protected function defaults(): array
    {
        return [
            'firstName' => self::faker()->randomElement(self::PRENOMS),
            'lastName' => self::faker()->randomElement(self::NOMS),
            // Numéro unique : l'email est contraint d'être unique en base.
            'email' => \sprintf('client%s@example.com', self::faker()->unique()->numerify('######')),
        ];
    }

    protected function initialize(): static
    {
        return $this->afterInstantiate(function (User $utilisateur): void {
            $utilisateur->setPassword(
                $this->passwordHasher->hashPassword($utilisateur, self::MOT_DE_PASSE_DEV),
            );
        });
    }

    public function admin(): static
    {
        return $this->with([
            'email' => 'admin@example.com',
            'firstName' => 'Administrateur',
            'lastName' => 'Boutique',
            'roles' => ['ROLE_ADMIN'],
        ]);
    }
}
