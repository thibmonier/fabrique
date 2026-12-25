<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use App\Tests\Acces\AccesWebTestCase;

/**
 * US-003, FR-024 / FR-026: the journey "drop a file, read the report" through the rendered pages.
 *
 * shortcut: drives the HTML with Symfony's BrowserKit, not a real browser (no JavaScript is used by
 * the screen); a Panther/Playwright run is worth adding when the screens gain Stimulus behaviour.
 */
final class ImportTest extends AccesWebTestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE anomalies, import_findings, imports, temps, projets, collaborateurs RESTART IDENTITY CASCADE');
        // US-008 reserves the import to the director, checked server-side by one policy for the
        // screen and the API alike. These tests therefore sign in like any caller would.
        $this->loginAs(self::DIRECTOR);
        $this->directory = sys_get_temp_dir() . '/import-browser-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory . '/*') ?: []);
        rmdir($this->directory);
        parent::tearDown();
    }

    public function testEmptyStateIsExplicitAndTheFormIsLabelled(): void
    {
        $crawler = $this->client->request('GET', '/imports');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Aucun import pour l\'instant');
        self::assertCount(1, $crawler->filter('label[for="type"]'));
        self::assertCount(1, $crawler->filter('label[for="fichier"]'));
        self::assertCount(1, $crawler->selectButton('Importer'));
    }

    public function testConformingFileLeadsToAReportWithoutRejection(): void
    {
        $this->submit('collaborateurs', $this->root('data/collaborateurs.csv'));
        $this->submit('projets', $this->root('data/projets.csv'));

        $this->submit('temps', $this->root('data/temps.csv'));
        self::assertResponseRedirects('/imports/IMP-0003');
        $this->client->followRedirect();

        self::assertSelectorTextContains('h1', 'Import IMP-0003 · temps.csv');
        self::assertSelectorTextContains('main', 'Les 526 lignes du fichier ont été importées.');
        self::assertSelectorTextContains('main', 'Aucune anomalie.');
    }

    public function testRejectedLinesAreListedByLineNumberWithTheirReason(): void
    {
        $this->submit('collaborateurs', $this->root('data/collaborateurs.csv'));
        $this->submit('projets', $this->root('data/projets.csv'));
        $file = $this->directory . '/temps.csv';
        file_put_contents($file, "id;collaborateur_id;projet_id;semaine_du;jours;valide\nT1;C09;P003;2026-07-20;5;oui\nT2;C10;P003;2026-13-45;5;oui\nT3;C10;P999;2026-07-20;5;oui\n");

        $this->submit('temps', $file);
        $crawler = $this->client->followRedirect();

        self::assertSelectorTextContains('main', '2 lignes ont été rejetées sur 3');
        // Grouped by type, in the order of docs/03: the unknown identifier comes before the invalid line.
        $rows = $crawler->filter('[data-anomaly-group] tbody tr')->each(static fn($row): string => trim($row->filter('th')->text()) . ' | ' . trim($row->filter('td')->text()));
        self::assertSame([
            '4 | Projet inconnu : P999. Anomalie créée, aucun objet créé.',
            '3 | Colonne « semaine_du » : date invalide « 2026-13-45 » (AAAA-MM-JJ attendu).',
        ], $rows);
    }

    public function testMissingFileShowsAnErrorMessageAndKeepsTheForm(): void
    {
        $this->client->request('GET', '/imports');
        $this->client->submitForm('Importer', ['type' => 'temps']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role="alert"]', 'Le fichier est obligatoire.');
        self::assertSelectorExists('form select[name="type"]');
    }

    public function testFileWithMissingColumnsShowsTheRefusal(): void
    {
        $file = $this->directory . '/temps.csv';
        file_put_contents($file, "id;jours\nT1;5\n");

        $this->submit('temps', $file);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role="alert"]', 'Colonnes manquantes');
    }

    public function testReportListsLinesMissingFromTheNewFile(): void
    {
        $this->submit('collaborateurs', $this->root('data/collaborateurs.csv'));
        $short = $this->directory . '/collaborateurs.csv';
        $lines = explode("\n", trim((string) file_get_contents($this->root('data/collaborateurs.csv'))));
        file_put_contents($short, implode("\n", array_slice($lines, 0, 27)) . "\n"); // header + C01..C26

        $this->submit('collaborateurs', $short);
        $this->client->followRedirect();

        self::assertSelectorTextContains('main', 'Elle reste en base');
        self::assertSelectorTextContains('main', 'C27');
    }

    public function testUnknownReportIs404(): void
    {
        $this->client->request('GET', '/imports/IMP-4040');

        self::assertResponseStatusCodeSame(404);
    }

    public function testTheThemeControlIsTheOneEveryScreenCarries(): void
    {
        $this->client->request('GET', '/imports');

        // The theme itself is chosen in the browser and kept in localStorage, so whether a click
        // applies it is checked where that can be observed: tests/Panther/ThemeChoiceTest.
        self::assertSelectorExists('[role="group"][aria-label="Thème"] [data-theme-choice="dark"]');
    }

    private function submit(string $type, string $path): void
    {
        $this->client->request('GET', '/imports');
        $this->client->submitForm('Importer', ['type' => $type, 'fichier' => $path]);
    }

    private function root(string $relative): string
    {
        return dirname(__DIR__, 2) . '/' . $relative;
    }
}
