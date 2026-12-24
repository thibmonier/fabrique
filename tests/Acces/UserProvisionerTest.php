<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\Role;
use App\Acces\Security\UserProvisioner;

/**
 * US-008 / NFR-004, OWASP A04 and A07: the one place where a password becomes a hash, and where a
 * password that breaks the policy is refused before anything is stored.
 */
final class UserProvisionerTest extends AccesWebTestCase
{
    private UserProvisioner $provisioner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provisioner = self::getContainer()->get(UserProvisioner::class);
    }

    public function testAnAccountIsStoredWithNormalisedEmailAndAnArgon2idHash(): void
    {
        $plain = bin2hex(random_bytes(12));

        $user = $this->provisioner->create('U20', '  Nouveau.Compte@Example.INVALID ', 'Compte fictif', Role::ChefDeProjet, 'C03', $plain);

        self::assertSame('nouveau.compte@example.invalid', $user->getEmail());
        self::assertSame('nouveau.compte@example.invalid', $user->getUserIdentifier());
        self::assertSame('Compte fictif', $user->getNom());
        self::assertSame(Role::ChefDeProjet, $user->getRole());
        self::assertSame('C03', $user->getCollaborateurId());
        self::assertSame(['ROLE_USER', 'ROLE_CHEF_DE_PROJET'], $user->getRoles());
        self::assertStringStartsWith('$argon2id$', $user->getPassword());
        self::assertStringNotContainsString($plain, $user->getPassword());
        self::assertSame($user->getPassword(), $this->connection()->fetchOne('SELECT mot_de_passe FROM utilisateurs WHERE id = ?', ['U20']));
    }

    public function testABlankEmailIsRefusedAndNothingIsStored(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Adresse e-mail obligatoire.');

        try {
            $this->provisioner->create('U21', "  \t ", 'Sans adresse', Role::Directeur, null, bin2hex(random_bytes(12)));
        } finally {
            self::assertSame(0, $this->rowCount("SELECT COUNT(*) FROM utilisateurs WHERE id = 'U21'"));
        }
    }

    public function testAPasswordBreakingThePolicyIsRefusedWithItsReasonsAndNothingIsStored(): void
    {
        try {
            $this->provisioner->create('U22', 'faible@example.invalid', 'Mot de passe faible', Role::Directeur, null, 'court');
            self::fail('A 5-character password must be refused');
        } catch (\InvalidArgumentException $e) {
            self::assertNotSame('', $e->getMessage());
            self::assertStringNotContainsString('court', $e->getMessage(), 'The refusal must not echo the password');
        }

        self::assertSame(0, $this->rowCount("SELECT COUNT(*) FROM utilisateurs WHERE id = 'U22'"));
    }
}
