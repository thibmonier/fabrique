<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Security\PasswordPolicy;
use PHPUnit\Framework\TestCase;

/** Rule 11: 15 characters minimum, at least 64 accepted. */
final class PasswordPolicyTest extends TestCase
{
    public function testFourteenCharactersAreRefusedAndFifteenAccepted(): void
    {
        $policy = new PasswordPolicy();

        self::assertNotEmpty($policy->violations(str_repeat('a', 14), 'a@example.invalid'));
        self::assertSame([], $policy->violations(str_repeat('a', 15), 'a@example.invalid'));
    }

    public function testSixtyFourCharactersAreAccepted(): void
    {
        self::assertSame([], (new PasswordPolicy())->violations(str_repeat('é', 64), 'a@example.invalid'));
    }

    public function testAbsurdLengthsAreRefusedToBoundHashingCost(): void
    {
        self::assertNotEmpty((new PasswordPolicy())->violations(str_repeat('a', 129), 'a@example.invalid'));
    }

    public function testThePasswordCannotBeTheEmailAddress(): void
    {
        $email = 'camille.roux.longue@example.invalid';

        self::assertNotEmpty((new PasswordPolicy())->violations(strtoupper($email), $email));
    }
}
