<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\Role;
use App\Acces\Security\UserProvisioner;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class SeedDemoUsersCommandTest extends AccesWebTestCase
{
    public function testCommandCreatesFiveAccountsWithGeneratedPasswordsStoredHashed(): void
    {
        $tester = new CommandTester((new Application(self::bootKernel()))->find('app:acces:seed-demo-users'));
        $tester->execute([]);

        self::assertSame(0, $tester->getStatusCode());
        self::assertSame(5, $this->connection()->fetchOne('SELECT COUNT(*) FROM utilisateurs'));
        foreach ($this->connection()->fetchFirstColumn('SELECT mot_de_passe FROM utilisateurs') as $hash) {
            self::assertIsString($hash);
            self::assertStringStartsWith('$argon2id$', $hash);
            self::assertStringNotContainsString($hash, $tester->getDisplay(), 'The hash is not printed');
        }
        self::assertStringContainsString('directeur@example.invalid', $tester->getDisplay());
    }

    public function testShortPasswordIsRefusedAtCreation(): void
    {
        $provisioner = self::getContainer()->get(UserProvisioner::class);

        $this->expectException(\InvalidArgumentException::class);
        $provisioner->create('U77', 'short@example.invalid', 'Test', Role::ChefDeProjet, 'C01', 'too-short');
    }

    public function testEmptyEmailIsRefused(): void
    {
        $provisioner = self::getContainer()->get(UserProvisioner::class);

        $this->expectException(\InvalidArgumentException::class);
        $provisioner->create('U77', '  ', 'Test', Role::ChefDeProjet, 'C01', str_repeat('x', 20));
    }
}
