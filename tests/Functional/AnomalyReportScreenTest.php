<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-004, FR-023 / INT-01, TASK-052: the screen of an import shows its anomalies grouped by type, with
 * their count, and says so when there are none. It reads the same AnomalyReport as GET /api/anomalies:
 * the two channels are compared on the same import. Runs on the fictional dataset.
 *
 * shortcut: BrowserKit, like the import screen's other tests; the keyboard journey in a real browser
 * is worth adding to tests/Panther when the report gains behaviour beyond links.
 */
final class AnomalyReportScreenTest extends AccesWebTestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncateImports();
        $this->file = tempnam(sys_get_temp_dir(), 'anomalies-screen-') ?: throw new \RuntimeException('no temporary file');
        $this->loginAs(self::DIRECTOR);
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        $this->connection()->executeStatement("DELETE FROM temps WHERE id LIKE 'ZS%'");
        $this->truncateImports();
        parent::tearDown();
    }

    public function testTheAnomaliesAreGroupedByTypeAndEachGroupShowsItsCount(): void
    {
        $crawler = $this->openReportOf(self::WITH_ANOMALIES);

        self::assertSame(
            [['identifiant_inconnu', 'Identifiant inconnu', '1'], ['ligne_invalide', 'Ligne invalide', '1'], ['doublon_exact', 'Doublon exact', '1'], ['identifiant_rapproche', 'Identifiant rapproché', '2']],
            $crawler->filter('[data-anomaly-group]')->each(static fn(Crawler $g): array => [(string) $g->attr('data-anomaly-group'), trim($g->filter('h2 .label')->text()), trim($g->filter('h2 .count')->text())]),
        );
    }

    public function testEachAnomalyShowsItsLineAndAMessageThatNamesTheDataToCorrect(): void
    {
        $crawler = $this->openReportOf(self::WITH_ANOMALIES);

        $rows = $crawler->filter('[data-anomaly-group="identifiant_inconnu"] tbody tr')->each(static fn(Crawler $r): string => trim($r->filter('th')->text()) . ' | ' . trim($r->filter('td')->text()));
        self::assertSame(['3 | Projet inconnu : P099. Anomalie créée, aucun objet créé.'], $rows);
        self::assertSelectorTextContains('[data-anomaly-group="ligne_invalide"]', 'date invalide « 2026-13-45 »');
    }

    public function testTheLevelIsWrittenOutAndNotOnlyColoured(): void
    {
        $crawler = $this->openReportOf(self::WITH_ANOMALIES);

        self::assertStringContainsString('Bloquante', $crawler->filter('[data-anomaly-group="identifiant_inconnu"] .level')->text());
        self::assertStringContainsString('n\'entre dans aucun total', $crawler->filter('[data-anomaly-group="identifiant_inconnu"] .level')->text());
        self::assertStringContainsString('Tolérée', $crawler->filter('[data-anomaly-group="doublon_exact"] .level')->text());
    }

    public function testTheScreenAndTheApiReportTheSameCountsForTheSameImport(): void
    {
        $crawler = $this->openReportOf(self::WITH_ANOMALIES);
        $this->client->request('GET', '/api/anomalies?import=IMP-0001');
        $api = $this->json();

        $screen = $crawler->filter('[data-anomaly-group]')->each(static fn(Crawler $g): array => [(string) $g->attr('data-anomaly-group'), (int) $g->filter('h2 .count')->text()]);
        $fromApi = array_map(static fn(mixed $g): array => is_array($g) ? [$g['type'], $g['nombre']] : [], is_array($api['par_type']) ? $api['par_type'] : []);
        self::assertSame($fromApi, $screen);
        self::assertSame($api['total'], array_sum(array_column($screen, 1)));
    }

    public function testAnImportWithoutAnomalySaysSoAndNamesTheLinesImported(): void
    {
        $crawler = $this->openReportOf("ZS1;C09;P003;2026-07-20;5;oui\nZS2;C10;P003;2026-07-20;5;oui\n");

        self::assertCount(0, $crawler->filter('[data-anomaly-group]'));
        self::assertSelectorTextContains('[data-anomaly-empty]', 'Aucune anomalie');
        self::assertSelectorTextContains('[data-anomaly-empty]', 'Les 2 lignes du fichier ont été importées sans réserve.');
    }

    public function testTheGroupsCanBeReachedFromTheKeyboardAndTheTablesScroll(): void
    {
        $crawler = $this->openReportOf(self::WITH_ANOMALIES);

        $targets = $crawler->filter('nav[aria-label="Types d\'anomalies"] a')->each(static fn(Crawler $a): string => substr((string) $a->attr('href'), 1));
        self::assertCount(4, $targets);
        foreach ($targets as $id) {
            self::assertCount(1, $crawler->filter('[id="' . $id . '"]'), "the link to #$id has a target");
        }
        $regions = $crawler->filter('[data-anomaly-group] .table-scroll')->each(static fn(Crawler $r): array => [$r->attr('tabindex'), $r->attr('aria-labelledby')]);
        self::assertCount(4, $regions);
        foreach ($regions as [$tabindex, $label]) {
            self::assertSame('0', $tabindex, 'a scrollable region is focusable');
            self::assertNotEmpty($label);
        }
    }

    public function testTheScreenWearsTheCommonShellAndBringsNoLayoutOfItsOwn(): void
    {
        $crawler = $this->openReportOf(self::WITH_ANOMALIES);

        self::assertSelectorExists('[role="group"][aria-label="Thème"]');
        self::assertCount(0, $crawler->filter('style'), 'no inline stylesheet');
        self::assertCount(1, $crawler->filter('main h1'));
    }

    private const string WITH_ANOMALIES = "ZS1;C09;P003;2026-07-20;5;oui\nZS2;C10;P099;2026-07-20;5;oui\nZS1;C09;P003;2026-07-20;5;oui\nZS3; c11 ;p003;2026-07-20;5;oui\nZS4;C12;P003;2026-13-45;5;oui\n";

    private function openReportOf(string $lines): Crawler
    {
        file_put_contents($this->file, "id;collaborateur_id;projet_id;semaine_du;jours;valide\n" . $lines);
        $this->client->request('GET', '/imports');
        $this->client->submitForm('Importer', ['type' => 'temps', 'fichier' => $this->file]);
        self::assertResponseRedirects('/imports/IMP-0001');

        return $this->client->followRedirect();
    }

    private function truncateImports(): void
    {
        $this->connection()->executeStatement('TRUNCATE anomalies, import_findings, imports RESTART IDENTITY CASCADE');
    }
}
