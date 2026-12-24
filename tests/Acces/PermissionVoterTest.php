<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/** The voter lets templates ask the same policy, so forbidden actions are absent from screens. */
final class PermissionVoterTest extends AccesWebTestCase
{
    public function testVoterFollowsThePolicyForBothProfiles(): void
    {
        $this->actAs(self::MANAGER_C01);
        $checker = self::getContainer()->get('security.authorization_checker');

        self::assertFalse($checker->isGranted('cost.daily.view'));
        self::assertTrue($checker->isGranted('note.write', 'C01'));
        self::assertFalse($checker->isGranted('note.write', 'C02'), 'Not own project');

        $this->actAs(self::DIRECTOR);
        self::assertTrue($checker->isGranted('cost.daily.view'));
        self::assertFalse($checker->isGranted('weekly_point.enter', 'C01'), 'Director reads, never enters');
    }

    public function testUnknownAttributeIsRefusedByDefault(): void
    {
        $this->actAs(self::DIRECTOR);

        self::assertFalse(self::getContainer()->get('security.authorization_checker')->isGranted('anything.else'));
    }

    private function actAs(string $email): void
    {
        $user = self::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(Utilisateur::class, $user);
        self::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    }
}
