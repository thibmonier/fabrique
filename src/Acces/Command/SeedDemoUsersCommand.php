<?php

declare(strict_types=1);

namespace App\Acces\Command;

use App\Acces\Domain\Role;
use App\Acces\Entity\Utilisateur;
use App\Acces\Security\UserProvisioner;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Creates the fictional accounts of the prototype: one per project manager of the dataset (C01 to
 * C04) and one director. Passwords are generated at run time and printed once: nothing secret
 * is versioned (NFR-009). Names come from data/collaborateurs.csv, all fictional.
 */
#[AsCommand(name: 'app:acces:seed-demo-users', description: 'Crée les comptes fictifs (chefs de projet et directeur) avec des mots de passe générés')]
final class SeedDemoUsersCommand extends Command
{
    /** @var list<array{string, string, string, Role, ?string}> id, e-mail, name, role, collaborator id */
    private const ACCOUNTS = [
        ['U01', 'camille.roux@example.invalid', 'Camille Roux', Role::ChefDeProjet, 'C01'],
        ['U02', 'hugo.lemaire@example.invalid', 'Hugo Lemaire', Role::ChefDeProjet, 'C02'],
        ['U03', 'ines.garnier@example.invalid', 'Inès Garnier', Role::ChefDeProjet, 'C03'],
        ['U04', 'yanis.morel@example.invalid', 'Yanis Morel', Role::ChefDeProjet, 'C04'],
        ['U09', 'directeur@example.invalid', 'Direction (compte fictif)', Role::Directeur, null],
    ];

    public function __construct(private readonly UserProvisioner $provisioner, private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->entityManager->createQuery('DELETE FROM ' . Utilisateur::class)->execute();
        $rows = [];
        foreach (self::ACCOUNTS as [$id, $email, $nom, $role, $collaborateurId]) {
            $password = bin2hex(random_bytes(12));
            $this->provisioner->create($id, $email, $nom, $role, $collaborateurId, $password);
            $rows[] = [$email, $role->label(), $password];
        }
        $io->table(['E-mail', 'Profil', 'Mot de passe (affiché une seule fois)'], $rows);

        return Command::SUCCESS;
    }
}
