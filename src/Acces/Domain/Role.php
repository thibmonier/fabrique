<?php

declare(strict_types=1);

namespace App\Acces\Domain;

/**
 * The two profiles of the prototype (docs/01, "Utilisateurs").
 * shortcut: a backed enum instead of a `role` table, because fine-grained roles are out of scope;
 * move to a table when roles become configurable.
 */
enum Role: string
{
    case ChefDeProjet = 'chef_de_projet';
    case Directeur = 'directeur';

    public function label(): string
    {
        return match ($this) {
            self::ChefDeProjet => 'Chef de projet',
            self::Directeur => 'Directeur',
        };
    }

    public function securityRole(): string
    {
        return match ($this) {
            self::ChefDeProjet => 'ROLE_CHEF_DE_PROJET',
            self::Directeur => 'ROLE_DIRECTEUR',
        };
    }
}
