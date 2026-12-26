<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * TASK-066, US-006 / FR-004: the two margins on the project sheet, the way to open their
 * calculation, and the states that must not be mistaken for each other (docs/02, "Valeurs non
 * calculables"; docs/04, "Chiffres et couleur"). Dataset: P001 sells 320 days for 204 800 EUR,
 * consumed 214, 146 left, every profile at 410 EUR/day.
 *
 * shortcut: markup only, as ProjectSheetTest; keyboard and rendering are covered by the Panther test.
 */
final class ProjectMarginsTest extends AccesWebTestCase
{
    public function testUs006BothMarginsAndTheirGapAreOnTheSheet(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $sheet = $this->sheet('P001');

        self::assertSame('35,9 %', $this->value($sheet, 'marge_vendue'));
        self::assertSame('27,9 %', $this->value($sheet, 'marge_terminaison'));
        self::assertStringContainsString('Vendue à 35,9 %', $this->hint($sheet, 'marge_terminaison'));
        self::assertStringContainsString('écart de −8,0 points', $this->plain($sheet->filter('[data-figure="marge_terminaison"]')->text()));
    }

    public function testUs006TheCalculationNamesTheFormulaTheTermsAndTheResult(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $detail = $this->sheet('P001')->filter('[data-figure="marge_terminaison"] details[data-calculation]');

        self::assertCount(1, $detail, 'the calculation opens from the figure');
        $text = $this->plain($detail->text());
        self::assertStringContainsString('(Montant du contrat − coût du consommé − coût du reste à faire) ÷ montant du contrat', $text);
        self::assertSame('204 800 €', $this->term($detail, 'contrat'));
        self::assertSame('−87 740 €', $this->term($detail, 'consomme'));
        self::assertSame('−59 860 €', $this->term($detail, 'reste'));
        self::assertSame('57 200 € · 27,9 %', $this->term($detail, 'resultat'));
    }

    public function testUs006TheSoldMarginCalculationUsesTheSoldDays(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $detail = $this->sheet('P001')->filter('[data-figure="marge_vendue"] details[data-calculation]');

        self::assertStringContainsString('(Montant du contrat − coût des jours vendus) ÷ montant du contrat', $this->plain($detail->text()));
        self::assertSame('−131 200 €', $this->term($detail, 'vendu'));
        self::assertSame('73 600 € · 35,9 %', $this->term($detail, 'resultat'));
    }

    public function testUs006AMarginThatCannotBeCalculatedStatesWhyAndIsNotZero(): void
    {
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("DELETE FROM couts_profils WHERE profil = 'QA'");
        $this->loginAs(self::MANAGER_C01);

        $sheet = $this->sheet('P001');

        foreach (['marge_vendue', 'marge_terminaison'] as $key) {
            $card = $sheet->filter('[data-figure="' . $key . '"]');
            self::assertSame('—', trim($card->filter('[data-figure-value]')->text()), 'a dash, never a zero');
            self::assertStringNotContainsString('0,0', $card->text());
            self::assertStringContainsString('Non calculable', $card->text());
            self::assertStringContainsString("n'a pas de coût journalier", $card->text());
            self::assertCount(0, $card->filter('details[data-calculation]'), 'nothing to explain without a result');
            self::assertCount(0, $card->filter('.chip-warning, .chip-critical, .num-negative'), 'an unknown value takes no status colour');
        }
    }

    public function testUs006AGenuineZeroMarginIsShownAsZero(): void
    {
        // Contract = 320 days x 410 EUR: the sold margin is exactly 0 %, a known value.
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("UPDATE projets SET montant_contrat = 131200 WHERE id = 'P001'");
        $this->loginAs(self::MANAGER_C01);

        $sheet = $this->sheet('P001');

        self::assertSame('0,0 %', $this->value($sheet, 'marge_vendue'));
        self::assertStringNotContainsString('Non calculable', $sheet->filter('[data-figure="marge_vendue"]')->text());
    }

    public function testUs006ALossIsRedWithItsSignAndAWord(): void
    {
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("UPDATE projets SET montant_contrat = 100000 WHERE id = 'P001'");
        $this->loginAs(self::MANAGER_C01);

        $card = $this->sheet('P001')->filter('[data-figure="marge_vendue"]');

        self::assertSame('−31,2 %', $this->plain(trim($card->filter('[data-figure-value]')->text())));
        self::assertCount(1, $card->filter('[data-figure-value].num-negative'));
        self::assertStringContainsString('Perte', $card->text(), 'a word accompanies the colour');
    }

    public function testUs006AFavourableGapTakesNoAlertColour(): void
    {
        // More sold days than the landing: the margin at completion beats the margin sold.
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("UPDATE projets SET jours_vendus = 400 WHERE id = 'P001'");
        $this->loginAs(self::MANAGER_C01);

        $card = $this->sheet('P001')->filter('[data-figure="marge_terminaison"]');

        self::assertStringContainsString('écart de +', $this->plain($card->text()));
        self::assertCount(0, $card->filter('.chip-warning, .chip-critical, .num-negative'), 'a gain is not an alert');
    }

    public function testUs006AnUnfavourableGapNamesItsStatusWithAWord(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $card = $this->sheet('P001')->filter('[data-figure="marge_terminaison"]');

        // 8,008 points lost, shown as −8,0: past the red threshold of 8 (docs/02).
        self::assertCount(1, $card->filter('.chip-critical'));
        self::assertStringContainsString('Critique', $card->filter('.chip-critical')->text());
    }

    public function testUs006TheDirectorSeesTheMarginsOfTheSameProject(): void
    {
        $this->loginAs(self::DIRECTOR);

        $sheet = $this->sheet('P001');

        self::assertSame('27,9 %', $this->value($sheet, 'marge_terminaison'));
        self::assertSame('−87 740 €', $this->term($sheet->filter('[data-figure="marge_terminaison"]'), 'consomme'));
    }

    private function sheet(string $id): Crawler
    {
        $crawler = $this->client->request('GET', '/projets/' . $id);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function value(Crawler $sheet, string $key): string
    {
        return $this->plain(trim($sheet->filter('[data-figure="' . $key . '"] [data-figure-value]')->text()));
    }

    private function hint(Crawler $sheet, string $key): string
    {
        return $this->plain($sheet->filter('[data-figure="' . $key . '"] .figure-hint')->text());
    }

    private function term(Crawler $scope, string $term): string
    {
        $row = $scope->filter('[data-term="' . $term . '"] dd');
        self::assertCount(1, $row, "term $term is missing");

        return $this->plain(trim($row->text()));
    }

    /** The screen groups digits with narrow no-break spaces; the tests read them as plain spaces. */
    private function plain(string $text): string
    {
        return (string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $text);
    }

    protected function tearDown(): void
    {
        if ($this->connection()->isTransactionActive()) {
            $this->connection()->rollBack();
        }

        parent::tearDown();
    }
}
