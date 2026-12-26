<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\BillingBalance;
use App\Pilotage\Computed;
use App\Pilotage\NotComputable;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;
use App\Tests\Web\ExpectedBilling;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * US-012 / PRJ-05, docs/02: "reste à facturer sur le produit" = CA produit − facturé, if positive;
 * "facturé d'avance" = facturé − CA produit, if positive. The cases are `echeancier.solde` of
 * data/resultats_attendus.json, in cents, written by hand.
 */
final class BillingBalanceTest extends TestCase
{
    /** @return iterable<string, array{string, int, int, int, int}> */
    public static function balances(): iterable
    {
        foreach (ExpectedBilling::balances() as $case) {
            yield $case['projet'] => [$case['projet'], $case['ca_produit'], $case['facture'], $case['reste'], $case['avance']];
        }
    }

    #[DataProvider('balances')]
    public function testAnAmountIsRemainingOrAdvancedNeverBoth(string $project, int $produced, int $invoiced, int $remaining, int $advance): void
    {
        $balance = BillingBalance::of(new Computed(Ratio::fromInt($produced)), $invoiced);

        self::assertInstanceOf(Computed::class, $balance->remaining, $project);
        self::assertInstanceOf(Computed::class, $balance->advance, $project);
        self::assertTrue(Ratio::fromInt($remaining)->equals($balance->remaining->value), "remaining of $project");
        self::assertTrue(Ratio::fromInt($advance)->equals($balance->advance->value), "advance of $project");
    }

    public function testWithoutProducedRevenueNeitherFigureIsAZero(): void
    {
        $balance = BillingBalance::of(new NotComputable(Reason::SoldDaysMissing), 100);

        self::assertInstanceOf(NotComputable::class, $balance->remaining);
        self::assertInstanceOf(NotComputable::class, $balance->advance);
        self::assertSame(Reason::SoldDaysMissing, $balance->remaining->reason);
    }
}
