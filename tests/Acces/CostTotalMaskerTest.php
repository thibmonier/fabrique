<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Actor;
use App\Acces\Domain\Role;
use App\Acces\Masking\CostContribution;
use App\Acces\Masking\CostTotalMasker;
use PHPUnit\Framework\TestCase;

/** NFR-006 (TASK-027): a total that would let someone deduce one person's cost is masked. */
final class CostTotalMaskerTest extends TestCase
{
    private CostTotalMasker $masker;
    private Actor $manager;
    private Actor $director;

    protected function setUp(): void
    {
        $this->masker = new CostTotalMasker(new AccessPolicy());
        $this->manager = new Actor('U01', Role::ChefDeProjet, 'C01');
        $this->director = new Actor('U09', Role::Directeur, null);
    }

    public function testTotalOverSeveralPeopleAndProfilesIsShown(): void
    {
        $total = $this->masker->mask($this->manager, [$this->line('C05', 'Dév. front', 10), $this->line('C06', 'Dév. back', 20)]);

        self::assertFalse($total->isMasked());
        self::assertSame(30_00, $total->amountCents);
    }

    public function testTotalOverOnePersonIsMaskedWithAReasonAndNoAmount(): void
    {
        $total = $this->masker->mask($this->manager, [$this->line('C05', 'Dév. front', 10), $this->line('C05', 'Dév. front', 5)]);

        self::assertTrue($total->isMasked());
        self::assertNull($total->amountCents);
        self::assertStringContainsString('une seule personne', (string) $total->reason);
    }

    public function testTotalOverOneProfileOnlyIsMaskedBecauseTotalOverDaysIsTheDailyCost(): void
    {
        $total = $this->masker->mask($this->manager, [$this->line('C11', 'Dév. back', 10), $this->line('C12', 'Dév. back', 5)]);

        self::assertTrue($total->isMasked());
        self::assertStringContainsString('un seul profil', (string) $total->reason);
    }

    public function testDirectorMayKnowDailyCostsSoNothingIsMasked(): void
    {
        $total = $this->masker->mask($this->director, [$this->line('C05', 'Dév. front', 10)]);

        self::assertFalse($total->isMasked());
        self::assertSame(10_00, $total->amountCents);
    }

    public function testEmptyTotalConcernsNobodyAndIsShownAsZero(): void
    {
        $total = $this->masker->mask($this->manager, []);

        self::assertFalse($total->isMasked());
        self::assertSame(0, $total->amountCents);
    }

    private function line(string $person, string $profile, int $euros): CostContribution
    {
        return new CostContribution($person, $profile, 1.0, $euros * 100);
    }
}
