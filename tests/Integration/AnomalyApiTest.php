<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * US-004, FR-023 / INT-01, TASK-051: GET /api/anomalies?import= is the anomaly report of one import,
 * grouped by type and counted by level, in RFC 9457 when it cannot answer. It runs on the fictional
 * dataset: C09 and P003 exist, P099 does not.
 */
final class AnomalyApiTest extends AccesWebTestCase
{
    private const string CSV = <<<'CSV'
        id;collaborateur_id;projet_id;semaine_du;jours;valide
        ZA1;C09;P003;2026-07-20;5;oui
        ZA2;C10;P099;2026-07-20;5;oui
        ZA1;C09;P003;2026-07-20;5;oui
        ZA3; c11 ;p003;2026-07-20;5;oui
        ZA4;C12;P003;2026-13-45;5;oui
        CSV;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncateImports();
        $this->file = tempnam(sys_get_temp_dir(), 'anomalies-') ?: throw new \RuntimeException('no temporary file');
        file_put_contents($this->file, self::CSV . "\n");
        $this->loginAs(self::DIRECTOR);
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        $this->connection()->executeStatement("DELETE FROM temps WHERE id LIKE 'ZA%'");
        $this->truncateImports();
        parent::tearDown();
    }

    public function testTheReportOfAnImportListsEachAnomalyWithItsTypeItsLevelAndItsLine(): void
    {
        $reference = $this->importTheFile();

        $this->client->request('GET', '/api/anomalies?import=' . $reference);

        self::assertResponseStatusCodeSame(200);
        $report = $this->json();
        self::assertSame([$reference, 'temps.csv', 'temps'], [$report['import'], $report['fichier'], $report['type']]);
        self::assertSame([5, 2, 3], [$report['total'], $report['bloquantes'], $report['tolerees']]);
        $members = self::arrayOf($report['membres']);
        self::assertSame(
            [['identifiant_inconnu', 'bloquante', 3], ['doublon_exact', 'toleree', 4]],
            array_map(static fn(array $m): array => [$m['type'], $m['niveau'], $m['ligne']], array_slice($members, 0, 2)),
        );
    }

    public function testTheMessageNamesTheDataInCauseAndNotOnlyTheLine(): void
    {
        $this->client->request('GET', '/api/anomalies?import=' . $this->importTheFile());

        $messages = array_map(static fn(array $m): string => self::text($m['message']), self::arrayOf($this->json()['membres']));
        self::assertContains('Projet inconnu : P099. Anomalie créée, aucun objet créé.', $messages);
        self::assertContains('Colonne « semaine_du » : date invalide « 2026-13-45 » (AAAA-MM-JJ attendu).', $messages);
    }

    public function testTheAnomaliesAreGroupedByTypeWithTheirCount(): void
    {
        $this->client->request('GET', '/api/anomalies?import=' . $this->importTheFile());

        self::assertSame(
            [['identifiant_inconnu', 'bloquante', 1], ['ligne_invalide', 'bloquante', 1], ['doublon_exact', 'toleree', 1], ['identifiant_rapproche', 'toleree', 2]],
            array_map(static fn(array $g): array => [$g['type'], $g['niveau'], $g['nombre']], self::arrayOf($this->json()['par_type'])),
        );
    }

    public function testAnImportWithoutAnomalyAnswersAnEmptyReportAndNotAnError(): void
    {
        file_put_contents($this->file, "id;collaborateur_id;projet_id;semaine_du;jours;valide\nZA1;C09;P003;2026-07-20;5;oui\n");

        $this->client->request('GET', '/api/anomalies?import=' . $this->importTheFile());

        self::assertResponseStatusCodeSame(200);
        self::assertSame([0, 0, 0, [], []], [$this->json()['total'], $this->json()['bloquantes'], $this->json()['tolerees'], $this->json()['membres'], $this->json()['par_type']]);
    }

    public function testAnImportThatDoesNotExistIsA404ProblemAndNotAnEmptyList(): void
    {
        $this->client->request('GET', '/api/anomalies?import=IMP-9999');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertSame('/erreurs/introuvable', $this->json()['type']);
        self::assertStringContainsString('IMP-9999', self::text($this->json()['detail']));
    }

    public function testAMalformedReferenceIsAsUnknownAsAMissingOne(): void
    {
        $this->client->request('GET', '/api/anomalies?import=abc');

        self::assertResponseStatusCodeSame(404);
    }

    public function testWithoutAnImportTheRequestIsIncompleteAndSaysWhichParameterIsMissing(): void
    {
        $this->client->request('GET', '/api/anomalies');

        self::assertResponseStatusCodeSame(400);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertSame('/erreurs/requete-invalide', $this->json()['type']);
        self::assertStringContainsString('« import »', self::text($this->json()['detail']));
    }

    public function testReadingTheReportTwiceGivesTheSameAnswerAndReplayingTheFileTheSameCounts(): void
    {
        $first = $this->importTheFile();
        $this->client->request('GET', '/api/anomalies?import=' . $first);
        $firstReport = $this->json();
        $anomalies = $this->rowCount('SELECT COUNT(*) FROM anomalies');

        $replay = $this->importTheFile();
        $this->client->request('GET', '/api/anomalies?import=' . $replay);
        $replayReport = $this->json();

        self::assertSame($anomalies, $this->rowCount('SELECT COUNT(*) FROM anomalies'));
        unset($firstReport['import'], $replayReport['import']);
        self::assertSame($firstReport, $replayReport);
    }

    public function testNothingOfTheReportIsACostOrAnAmount(): void
    {
        $this->client->request('GET', '/api/anomalies?import=' . $this->importTheFile());

        self::assertDoesNotMatchRegularExpression('/cout|coût|montant|tjm|€/iu', (string) $this->client->getResponse()->getContent());
    }

    private function importTheFile(): string
    {
        $this->client->request('POST', '/api/imports', ['type' => 'temps'], ['fichier' => new UploadedFile($this->file, 'temps.csv', 'text/csv', null, true)], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(200);

        return self::text($this->json()['id']);
    }

    private function truncateImports(): void
    {
        $this->connection()->executeStatement('TRUNCATE anomalies, import_findings, imports RESTART IDENTITY CASCADE');
    }

    /** @return list<array<mixed>> */
    private static function arrayOf(mixed $value): array
    {
        self::assertIsArray($value);

        $arrays = [];
        foreach ($value as $item) {
            self::assertIsArray($item);
            $arrays[] = $item;
        }

        return $arrays;
    }
}
