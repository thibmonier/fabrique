<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * US-003, FR-024 / FR-026: POST /api/imports and GET /api/imports/{id} follow architecture/api.md,
 * and their errors are RFC 9457 problem documents.
 */
final class ImportApiTest extends AccesWebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE anomalies, import_findings, imports, temps, projets, collaborateurs RESTART IDENTITY CASCADE');
        // US-008 reserves the import to the director, checked server-side by one policy for the
        // screen and the API alike. These tests therefore sign in like any caller would.
        $this->loginAs(self::DIRECTOR);
    }

    public function testPostReturnsTheReportWithItsDocumentedShape(): void
    {
        // FR-026: the report counts lines and lists the rejects with their line number.
        $this->post('collaborateurs', 'data/collaborateurs.csv');
        $this->post('projets', 'data/cas-limites/projets.csv');

        $report = $this->post('temps', 'data/cas-limites/temps.csv');

        self::assertResponseStatusCodeSame(200);
        self::assertResponseHeaderSame('content-type', 'application/json');
        self::assertSame('IMP-0003', $report['id']);
        self::assertSame('temps.csv', $report['fichier']);
        self::assertSame('U00', $report['auteur_id']);
        self::assertSame([34, 32, 0, 2], [$report['lignes_lues'], $report['lignes_creees'], $report['lignes_mises_a_jour'], $report['lignes_rejetees']]);
        self::assertSame(
            [['ligne' => 34, 'motif' => 'Doublon exact, ligne ignorée (déjà lue ligne 5).'], ['ligne' => 35, 'motif' => 'Projet inconnu : P999. Anomalie créée, aucun objet créé.']],
            $report['rejets'],
        );
        self::assertSame([], $report['lignes_absentes_signalees']);
        self::assertIsString($report['importe_le']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $report['importe_le']);
    }

    public function testGetReturnsTheStoredReport(): void
    {
        // FR-024: date, author, lines and rejects are kept and readable afterwards.
        $this->post('collaborateurs', 'data/collaborateurs.csv');
        $posted = $this->post('projets', 'data/cas-limites/projets.csv');

        self::assertIsString($posted['id']);
        $this->client->request('GET', '/api/imports/' . $posted['id'], server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame($posted, $this->decode());
    }

    public function testReplayThroughTheApiGivesTheSameCounts(): void
    {
        // FR-025: replaying a file updates, never duplicates.
        $first = $this->post('collaborateurs', 'data/collaborateurs.csv');
        $replay = $this->post('collaborateurs', 'data/collaborateurs.csv');

        self::assertSame([28, 28, 0], [$first['lignes_lues'], $first['lignes_creees'], $first['lignes_mises_a_jour']]);
        self::assertSame([28, 0, 28], [$replay['lignes_lues'], $replay['lignes_creees'], $replay['lignes_mises_a_jour']]);
    }

    public function testUnknownImportIsA404ProblemDocument(): void
    {
        $this->client->request('GET', '/api/imports/IMP-9999', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        $problem = $this->decode();
        self::assertSame('/erreurs/introuvable', $problem['type']);
        self::assertSame(404, $problem['status']);
        self::assertSame('Import introuvable : IMP-9999.', $problem['detail']);
    }

    public function testMissingFileIsA422WithAViolationForTheField(): void
    {
        $this->client->request('POST', '/api/imports', ['type' => 'temps'], [], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        $problem = $this->decode();
        self::assertSame('/erreurs/validation', $problem['type']);
        self::assertSame([['propertyPath' => 'fichier', 'message' => 'Le fichier est obligatoire.']], $this->violations($problem));
    }

    public function testMissingTypeAndFileGiveOneViolationEach(): void
    {
        $this->client->request('POST', '/api/imports', [], [], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['type', 'fichier'], array_column($this->violations($this->decode()), 'propertyPath'));
    }

    public function testUnknownTypeIsRefusedOnTheTypeField(): void
    {
        $this->post('factures', 'data/temps.csv', 422);

        self::assertSame([['propertyPath' => 'type', 'message' => 'Type d\'import inconnu : factures.']], $this->violations($this->decode()));
    }

    public function testFileWithMissingColumnsIsRefusedWithoutRecordingAnImport(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'imp');
        self::assertIsString($path);
        file_put_contents($path, "id;jours\nT1;5\n");

        $this->client->request('POST', '/api/imports', ['type' => 'temps'], ['fichier' => new UploadedFile($path, 'temps.csv', 'text/csv', null, true)], ['HTTP_ACCEPT' => 'application/json']);
        unlink($path);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('/erreurs/validation', $this->decode()['type']);
        self::assertStringContainsString('Colonnes manquantes', $this->violations($this->decode())[0]['message']);
        self::assertEquals(0, self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM imports'));
    }

    public function testTheOpenApiContractDescribesBothOperationsAndTheirErrors(): void
    {
        // TASK-016: the contract documents the two operations, the multipart body and the RFC 9457 errors.
        $this->client->request('GET', '/api/docs.jsonopenapi');
        self::assertResponseIsSuccessful();
        $contract = $this->decode();

        $post = $this->walk($contract, 'paths', '/api/imports', 'post');
        $get = $this->walk($contract, 'paths', '/api/imports/{id}', 'get');
        self::assertArrayHasKey('multipart/form-data', $this->walk($post, 'requestBody', 'content'));
        // 401 and 403: the import is the director's (US-008, ImportAccessListener), and the contract says so (US-034).
        self::assertEqualsCanonicalizing(['200', '400', '401', '403', '422'], array_keys($this->walk($post, 'responses')));
        self::assertArrayHasKey('example', $this->walk($post, 'responses', '200', 'content', 'application/json'));
        self::assertArrayHasKey('violations', $this->walk($post, 'responses', '422', 'content', 'application/problem+json', 'schema', 'properties'));
        self::assertArrayHasKey('application/problem+json', $this->walk($get, 'responses', '404', 'content'));
        self::assertIsString($post['description']);
        self::assertStringContainsString('Authentification', $post['description']);
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private function walk(array $data, string ...$path): array
    {
        foreach ($path as $key) {
            self::assertArrayHasKey($key, $data);
            self::assertIsArray($data[$key]);
            $data = $data[$key];
        }

        return $data;
    }

    /** @return array<mixed> */
    private function post(string $type, string $relativePath, int $expected = 200): array
    {
        $path = dirname(__DIR__, 2) . '/' . $relativePath;
        $this->client->request('POST', '/api/imports', ['type' => $type], ['fichier' => new UploadedFile($path, basename($path), 'text/csv', null, true)], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame($expected);

        return $this->decode();
    }

    /** @return array<mixed> */
    private function decode(): array
    {
        $decoded = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * @param array<mixed> $problem
     * @return list<array{propertyPath: string, message: string}>
     */
    private function violations(array $problem): array
    {
        $violations = $problem['violations'] ?? [];
        self::assertIsArray($violations);

        $list = [];
        foreach ($violations as $violation) {
            self::assertIsArray($violation);
            self::assertIsString($violation['propertyPath']);
            self::assertIsString($violation['message']);
            $list[] = ['propertyPath' => $violation['propertyPath'], 'message' => $violation['message']];
        }

        return $list;
    }
}
