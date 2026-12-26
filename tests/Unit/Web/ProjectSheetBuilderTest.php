<?php

declare(strict_types=1);

namespace App\Tests\Unit\Web;

use App\Acces\Masking\MaskedTotal;
use App\Pilotage\ConsumedLine;
use App\Pilotage\ProjectCalculator;
use App\Pilotage\ProjectFacts;
use App\Pilotage\ProjectStatusCalculator;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;
use App\Pilotage\Status;
use App\Pilotage\StatusFacts;
use App\Projet\Repository\ProjectSummary;
use App\Tests\Pilotage\ReferenceResults;
use App\Web\Portfolio\ProjectHealth;
use App\Web\Portfolio\ProjectSheet;
use App\Web\Portfolio\ProjectSheetBuilder;
use App\Web\Portfolio\SheetFigure;
use PHPUnit\Framework\TestCase;

/**
 * US-010 / PRJ-02, NFR-018: what the project sheet shows for a complete project and for each of the
 * "not computable" cases of docs/02. The figures come from the real calculator, never rebuilt here.
 */
final class ProjectSheetBuilderTest extends TestCase
{
    private const REFERENCE = '2027-01-18';

    public function testPrj02ACompleteProjectShowsTheFourFiguresAndTheDrift(): void
    {
        $sheet = $this->sheet(sold: 320.0, facts: $this->facts('320', '146'));

        self::assertSame(['360 j', '27,9 %', "0\u{00A0}€", '59,4 %'], $this->values($sheet), 'les quatre cartes validées, dans leur ordre');
        // PRJ-02: sold, consumed and remaining are still shown, under the landing, as the mockup does.
        self::assertSame('214 consommés + 146 restants, pour 320 vendus', $this->figure($sheet, 'atterrissage')->hint);
        self::assertSame('+12,5 %', $this->figure($sheet, 'atterrissage')->badge);
        self::assertSame('214 consommés + 146 restants, pour 320 vendus', $this->figure($sheet, 'atterrissage')->hint);
        self::assertSame([], $sheet->notices);
        self::assertSame([Status::Red, 'Critique'], [$sheet->health->status, $sheet->health->word], 'a drift of 12.5 % is past the red threshold');
        self::assertSame(Status::Red, $this->figure($sheet, 'atterrissage')->badgeStatus);
        self::assertSame('derive', $sheet->health->reasons[0]->criterion);
    }

    public function testPrj02WithoutRemainingWorkTheLandingIsNotComputableAndTheManagerIsAskedToEnterIt(): void
    {
        $sheet = $this->sheet(sold: 320.0, facts: $this->facts('320', null));

        self::assertSame(Reason::RemainingMissing->message(), $this->figure($sheet, 'atterrissage')->hint);
        self::assertNull($this->figure($sheet, 'atterrissage')->value, 'sans reste à faire, l’atterrissage ne se calcule pas');
        self::assertNull($this->figure($sheet, 'avancement')->value, 'et l’avancement non plus');
        self::assertSame(['Saisir le reste à faire du projet.'], array_map(static fn($n): string => $n->text, $sheet->notices));
        self::assertSame(Status::Orange, $sheet->health->status);
        self::assertSame('À surveiller', $sheet->health->word);
    }

    public function testPrj02WithoutSoldDaysTheSoldFigureIsMissingAndNeverZero(): void
    {
        foreach ([null, 0.0, -5.0] as $sold) {
            $sheet = $this->sheet(sold: $sold, facts: $this->facts(null, '146'));

            // Sans jours vendus, la sous-ligne de l'atterrissage s'arrete : jamais "pour 0 vendus".
            self::assertSame('214 consommés + 146 restants', $this->figure($sheet, 'atterrissage')->hint);
            self::assertSame('360 j', $this->figure($sheet, 'atterrissage')->value);
            self::assertNull($this->figure($sheet, 'atterrissage')->badge, 'no drift without sold days');
            self::assertSame(['Corriger les jours vendus du projet.'], array_map(static fn($n): string => $n->text, $sheet->notices));
            self::assertSame(Status::Orange, $sheet->health->status);
            self::assertContains('derive', array_map(static fn($r) => $r->criterion, $sheet->health->unknown), 'the drift is reported as not evaluable, not as green');
        }
    }

    public function testPrj02SoldDaysMissingStaysReportedWhenOtherMissingDataHidesItFromTheFormulas(): void
    {
        $sheet = $this->sheet(sold: null, facts: $this->facts(null, null, contractCents: 0));

        self::assertContains('Corriger les jours vendus du projet.', array_map(static fn($n): string => $n->text, $sheet->notices));
        self::assertSame(Status::Orange, $sheet->health->status);
    }

    public function testPrj02WithNoTimeEnteredTheNoticeIsInformativeAndTheProjectIsNotFlagged(): void
    {
        $facts = new ProjectFacts('T1', Ratio::fromDecimal('320'), 20480000, [], Ratio::fromDecimal('100'), 0);
        $sheet = $this->sheet(sold: 320.0, facts: $facts);

        self::assertStringContainsString('0 consommés', $this->figure($sheet, 'atterrissage')->hint);
        self::assertCount(1, $sheet->notices);
        self::assertFalse($sheet->notices[0]->requiresAction);
        self::assertSame(Reason::CostBasisMissing->message(), $sheet->notices[0]->text);
        self::assertSame(Status::Green, $sheet->health->status);
        self::assertSame('Sous contrôle', $sheet->health->word);
    }

    public function testInt02TheSheetCarriesTheDateOfTheLastImportAndTheReferenceDate(): void
    {
        $import = new \DateTimeImmutable('2027-01-18 06:00:00');
        $sheet = $this->sheet(sold: 320.0, facts: $this->facts('320', '146'), import: $import);

        self::assertSame($import, $sheet->lastImportAt);
        self::assertSame('18/01/2027', $sheet->referenceDate);
        // INT-02 : la date de reference reste portee par la fiche et affichee dans le cadre commun.
        // shortcut: la phrase "temps des semaines commencees avant le ..." disparait avec la carte
        // Consomme ; aucune maquette validee ne la porte. Ecart date du 26/12/2026 dans docs/04.
        self::assertStringContainsString('consommés', $this->figure($sheet, 'atterrissage')->hint);
    }

    private function sheet(?float $sold, ProjectFacts $facts, ?\DateTimeImmutable $import = null): ProjectSheet
    {
        $project = new ProjectSummary('T1', 'Projet de test', 'Client de test', 'Forfait', 'C01', $sold, 204800.0, 'actif', 'Recette', '2027-02-05');

        $today = new \DateTimeImmutable(self::REFERENCE);
        $indicators = (new ProjectCalculator())->calculate($facts);
        // Thresholds from the reference file, never rewritten here; the dates are those of a project in order.
        $status = (new ProjectStatusCalculator(ReferenceResults::thresholds()))->calculate($indicators, new StatusFacts($today, [], $today, $today, null));

        return (new ProjectSheetBuilder())->build($project, new ProjectHealth($indicators, $status, $today), MaskedTotal::visible(0), $import, $today);
    }

    private function facts(?string $sold, ?string $remaining, int $contractCents = 20480000): ProjectFacts
    {
        return new ProjectFacts(
            'T1',
            null === $sold ? null : Ratio::fromDecimal($sold),
            $contractCents,
            [new ConsumedLine(Ratio::fromDecimal('214'), 41000)],
            null === $remaining ? null : Ratio::fromDecimal($remaining),
            0,
        );
    }

    /** @return list<?string> */
    private function values(ProjectSheet $sheet): array
    {
        return array_map(static fn(SheetFigure $f): ?string => $f->value, $sheet->figures);
    }

    private function figure(ProjectSheet $sheet, string $key): SheetFigure
    {
        foreach ($sheet->figures as $figure) {
            if ($figure->key === $key) {
                return $figure;
            }
        }
        self::fail("No figure $key");
    }
}
