<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\Decision;
use App\Acces\Domain\Role;
use PHPUnit\Framework\TestCase;

final class DomainValuesTest extends TestCase
{
    public function testEachDecisionMapsToItsHttpStatus(): void
    {
        self::assertSame(
            [200, 401, 403, 404],
            array_map(static fn(Decision $d): int => $d->httpStatus(), [Decision::Allowed, Decision::Unauthenticated, Decision::Forbidden, Decision::NotFound]),
        );
    }

    public function testOnlyAllowedIsAllowed(): void
    {
        self::assertTrue(Decision::Allowed->isAllowed());
        foreach ([Decision::Unauthenticated, Decision::Forbidden, Decision::NotFound] as $refusal) {
            self::assertFalse($refusal->isAllowed());
        }
    }

    public function testRolesHaveALabelAndASecurityRole(): void
    {
        self::assertSame('Chef de projet', Role::ChefDeProjet->label());
        self::assertSame('Directeur', Role::Directeur->label());
        self::assertSame('ROLE_CHEF_DE_PROJET', Role::ChefDeProjet->securityRole());
        self::assertSame('ROLE_DIRECTEUR', Role::Directeur->securityRole());
    }
}
