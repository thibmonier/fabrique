<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use Symfony\Component\DomCrawler\Crawler;

/**
 * TASK-070, US-006 / NFR-006: the calculation behind a margin must not give a project manager the
 * daily cost back. Dataset: every profile costs 410 EUR/day; P001 has several profiles, P004 only
 * "Dév. back" (the case CostTotalMasker withholds: total ÷ days would be that profile's rate).
 *
 * The masking is proved by removing it: see the mutations listed in the sprint report.
 */
final class MarginDetailMaskingTest extends AccesWebTestCase
{
    private const COST_TERMS = ['consomme', 'reste', 'vendu'];

    public function testTheCostsOfASingleProfileProjectAreAbsentForTheProjectManager(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $sheet = $this->sheet('P004');

        foreach (self::COST_TERMS as $term) {
            self::assertCount(0, $sheet->filter('[data-term="' . $term . '"]'), "the term $term is a cost");
        }
        self::assertCount(2, $sheet->filter('[data-masked]'), 'each calculation says why its costs are missing');
        self::assertStringContainsString('un seul profil', $sheet->filter('[data-masked]')->first()->text());
    }

    public function testTheResultStaysDisplayedWhenTheCostsAreWithheld(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $sheet = $this->sheet('P004');

        foreach (['marge_vendue', 'marge_terminaison'] as $key) {
            self::assertMatchesRegularExpression('/^−?\d+,\d %$/u', $this->plain($sheet->filter("[data-figure=\"$key\"] [data-figure-value]")->text()));
            self::assertCount(1, $sheet->filter("[data-figure=\"$key\"] [data-term=\"resultat\"]"));
            self::assertDoesNotMatchRegularExpression('/€/u', $sheet->filter("[data-figure=\"$key\"] [data-term=\"resultat\"]")->text(), 'an amount in euros would give the cost back');
        }
    }

    public function testNoAmountOnTheManagersPageDividedByADayCountGivesTheDailyCost(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $page = $this->plain($this->sheet('P004')->text());

        preg_match_all('/(-?\d[\d ]*(?:,\d+)?) €/u', str_replace('−', '-', $page), $euros);
        preg_match_all('/(\d[\d ]*(?:,\d+)?) j\b/u', $page, $days);

        self::assertNotEmpty($days[1], 'the page shows day counts, so the check is not empty');
        foreach ($euros[1] as $amount) {
            foreach ($days[1] as $count) {
                // The staffing chart prints "0 j provisoires" (US-036): a zero count divides nothing.
                if (0.0 === $this->number($count)) {
                    continue;
                }
                $ratio = $this->number($amount) / $this->number($count);
                self::assertNotEquals(410.0, round(abs($ratio), 2), "$amount € ÷ $count j gives the daily cost");
            }
        }
    }

    public function testTheDirectorSeesEveryTermOfTheSameCalculation(): void
    {
        $this->loginAs(self::DIRECTOR);

        $sheet = $this->sheet('P004');

        foreach (['marge_vendue' => ['vendu'], 'marge_terminaison' => ['consomme', 'reste']] as $key => $terms) {
            foreach ($terms as $term) {
                self::assertCount(1, $sheet->filter("[data-figure=\"$key\"] [data-term=\"$term\"]"), "the director sees $term");
            }
        }
        self::assertCount(0, $sheet->filter('[data-masked]'));
    }

    public function testNoCostOfTheDirectorsViewReachesTheManagersPage(): void
    {
        $this->loginAs(self::DIRECTOR);
        $costs = $this->costAmounts($this->sheet('P004'));
        $this->logoutClient();
        $this->loginAs(self::MANAGER_C01);

        $page = $this->plain($this->sheet('P004')->html());

        self::assertCount(3, $costs, 'the director sees the three cost terms of P004');
        foreach ($costs as $amount) {
            self::assertStringNotContainsString($amount, $page);
        }
    }

    public function testAProjectWithSeveralProfilesStaysVisibleToTheProjectManager(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $sheet = $this->sheet('P001');

        self::assertCount(1, $sheet->filter('[data-figure="marge_terminaison"] [data-term="consomme"]'));
        self::assertCount(0, $sheet->filter('[data-masked]'));
    }

    /** @return list<string> the amounts of the cost terms of the sheet */
    private function costAmounts(Crawler $sheet): array
    {
        return array_values(array_unique($sheet->filter('[data-term="consomme"] dd, [data-term="reste"] dd, [data-term="vendu"] dd')->each(
            fn(Crawler $dd): string => ltrim($this->plain(trim($dd->text())), '−'),
        )));
    }

    private function sheet(string $id): Crawler
    {
        $crawler = $this->client->request('GET', '/projets/' . $id);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function number(string $text): float
    {
        return (float) str_replace(',', '.', str_replace(' ', '', $text));
    }

    private function plain(string $text): string
    {
        return (string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $text);
    }
}
