<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Acces\AccesWebTestCase;
use App\Tests\Pilotage\DatasetFacts;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-023 / TASK-122: the four indicators of the manager's home. Every figure is derived from the
 * oracle (data/resultats_attendus.json) and from the CSV files, never from the mockup's text: the
 * mockup says "379 600 €" invoiced where the oracle's four invoiced amounts add up to 379 550 €.
 * No curve is drawn: the weekly history it needs does not exist (docs/04).
 */
final class HomeFiguresTest extends AccesWebTestCase
{
    use HomePayload;

    private const THIN = "\u{202F}";
    private const NBSP = "\u{00A0}";
    private const MINUS = "\u{2212}";

    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
    }

    protected function tearDown(): void
    {
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        parent::tearDown();
    }

    public function testTheFourFiguresAndTheirSublinesComeFromTheCalculation(): void
    {
        $oracle = self::oracleProjects();
        $invoiced = (int) round(array_sum(array_map(static fn(string $id): float => self::number($oracle[$id]['facture'] ?? null), ['P001', 'P002', 'P003', 'P004'])));
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil');

        self::assertResponseIsSuccessful();
        $cards = $crawler->filter('[data-region="indicateurs"] [data-figure]');
        self::assertSame(['derive', 'marge', 'facture', 'temps'], $cards->each(static fn(Crawler $c): string => (string) $c->attr('data-figure')));
        self::assertSame('Dérive de mes projets', $this->label($crawler, 'derive'));
        self::assertSame('+4,5 %', $this->value($crawler, 'derive'));
        self::assertSame('1' . self::THIN . '087 jours à terminaison pour 1' . self::THIN . '040 vendus', $this->hint($crawler, 'derive'));
        self::assertSame('31,1 %', $this->value($crawler, 'marge'));
        self::assertSame('Vendue à 34,0 % · écart de ' . self::MINUS . '3,0 points', $this->hint($crawler, 'marge'));
        self::assertSame('58,7 %', $this->value($crawler, 'facture'), 'one decimal, as docs/02 asks; the mockup writes 59 %');
        self::assertSame('379' . self::THIN . sprintf('%03d', $invoiced % 1000) . self::NBSP . '€ sur 646' . self::THIN . '400' . self::NBSP . '€', $this->hint($crawler, 'facture'));
        self::assertSame('Temps saisis, semaine 2', $this->label($crawler, 'temps'));
        self::assertSame((string) $this->enteredInWeek2(['P001', 'P002', 'P003', 'P004']) . ' j', $this->value($crawler, 'temps'));
    }

    public function testNoCurveIsDrawnFromDataThatDoesNotExist(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil');

        $region = $crawler->filter('[data-region="indicateurs"]');
        self::assertCount(4, $region->filter('[data-figure]'));
        self::assertCount(0, $region->filter('svg, canvas, polyline, img'));
    }

    public function testApiAndScreenGiveTheSameFigures(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $crawler = $this->client->request('GET', '/accueil');
        $this->client->request('GET', self::HOME_API);
        $api = $this->homeFigures();

        self::assertSame(['derive', 'marge', 'facture', 'temps'], array_column($api, 'cle'));
        self::assertSame(array_column($api, 'valeur'), $crawler->filter('[data-figure-value]')->each(static fn(Crawler $v): string => trim($v->text())));
    }

    private function label(Crawler $page, string $key): string
    {
        return trim($page->filter(sprintf('[data-figure="%s"] .figure-label', $key))->text());
    }

    private function value(Crawler $page, string $key): string
    {
        return trim($page->filter(sprintf('[data-figure="%s"] [data-figure-value]', $key))->text());
    }

    private function hint(Crawler $page, string $key): string
    {
        return trim($page->filter(sprintf('[data-figure="%s"] .figure-hint', $key))->text());
    }

    /** @param list<string> $projects days of the week of 11/01/2027 in data/temps.csv, summed by hand from the file */
    private function enteredInWeek2(array $projects): int
    {
        $rows = array_map(static fn(string $line): array => str_getcsv($line, ';', '"', ''), file(DatasetFacts::dataPath() . '/temps.csv', FILE_IGNORE_NEW_LINES) ?: []);
        $days = 0;
        foreach ($rows as $row) {
            if ('2027-01-11' === ($row[3] ?? null) && in_array($row[2] ?? null, $projects, true)) {
                $days += (int) $row[4];
            }
        }

        return $days;
    }
}
