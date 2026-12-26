<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Integration\Import\ImportService;
use App\Integration\Import\ImportSubmission;
use App\Tests\Acces\AccesWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-034 / TASK-056, TASK-060, FR-029: the OpenAPI contract describes every operation (who may call
 * it, its parameters, its answers, its errors in RFC 9457) and its examples are what the API
 * really answers on the fictional dataset: an example that drifts from the code fails here.
 *
 * Figures in the examples come from the application, never from a hand (rule 6): when the code
 * changes them, regenerate the file from the live answer, which this test prints on a mismatch.
 * The reference date is the dataset's own, not the one phpunit.xml.dist sets for the other tests.
 */
final class ContractExamplesTest extends AccesWebTestCase
{
    private const string EXAMPLES = __DIR__ . '/../../src/Web/Api/Contract/exemples';

    protected function setUp(): void
    {
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        putenv('REFERENCE_DATE=2027-01-18');
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
    }

    protected function tearDown(): void
    {
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        putenv('REFERENCE_DATE=2031-03-05');
        parent::tearDown();
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function successExamples(): iterable
    {
        yield 'me' => ['me', self::MANAGER_C01, '/api/me'];
        yield 'list of projects' => ['projets', self::MANAGER_C01, '/api/projets?q=intranet'];
        yield 'project' => ['projet', self::MANAGER_C01, '/api/projets/P001'];
        yield 'billing schedule' => ['echeancier', self::MANAGER_C01, '/api/projets/P004/echeances'];
        yield 'staffing' => ['staffing', self::MANAGER_C01, '/api/projets/P001/staffing'];
        yield 'daily costs' => ['couts-profils', self::DIRECTOR, '/api/couts-profils'];
        yield 'cost total' => ['couts-total', self::DIRECTOR, '/api/couts/total?projet=P001'];
    }

    #[DataProvider('successExamples')]
    public function testEverySuccessExampleIsWhatTheApiAnswers(string $file, string $email, string $url): void
    {
        $this->loginAs($email);
        $this->client->request('GET', $url);

        self::assertSame(self::example($file), $this->json(), "exemples/$file.json differs from the live answer of $url");
    }

    /** US-004 / TASK-051: the report of an import, on a file whose anomalies are known: one of each kind that a director meets first. */
    public function testTheAnomalyReportExampleIsWhatTheApiAnswers(): void
    {
        $this->importOneFileWithAnomalies();
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', '/api/anomalies?import=IMP-0001');

        self::assertSame(self::example('anomalies'), $this->json(), 'exemples/anomalies.json differs from the live answer of /api/anomalies?import=IMP-0001');
        $this->clearImports();
    }

    public function testTheLoginExampleIsARequestTheApiReadsAndItsAnswerIsTheMeExample(): void
    {
        $request = self::arrayAt($this->operation('/api/login', 'post'), 'requestBody', 'content', 'application/json', 'example');
        self::assertSame(['email', 'password'], array_keys($request));

        // The password of the example is a placeholder: the account's real one is random per test.
        $this->logoutClient();
        $this->apiLogin(self::text($request['email']));

        self::assertResponseIsSuccessful();
        self::assertSame(self::example('me'), $this->json());
    }

    /** @return iterable<string, array{?string, string, string, string, string, int}> */
    public static function errorExamples(): iterable
    {
        yield '401 on a read' => [null, 'GET', '/api/projets', '/api/projets', 'get', 401];
        yield '401 on login' => [null, 'POST', '/api/login', '/api/login', 'post', 401];
        yield '403 daily cost' => [self::MANAGER_C01, 'GET', '/api/couts-profils', '/api/couts-profils', 'get', 403];
        yield '403 import' => [self::MANAGER_C01, 'GET', '/api/imports/IMP-0001', '/api/imports/{id}', 'get', 403];
        yield '404 project' => [self::MANAGER_C01, 'GET', '/api/projets/P005', '/api/projets/{id}', 'get', 404];
        yield '404 cost total' => [self::MANAGER_C01, 'GET', '/api/couts/total?projet=P005', '/api/couts/total', 'get', 404];
        yield '403 anomalies' => [self::MANAGER_C01, 'GET', '/api/anomalies?import=IMP-0001', '/api/anomalies', 'get', 403];
        yield '404 anomalies' => [self::DIRECTOR, 'GET', '/api/anomalies?import=IMP-9999', '/api/anomalies', 'get', 404];
        yield '400 anomalies' => [self::DIRECTOR, 'GET', '/api/anomalies', '/api/anomalies', 'get', 400];
        yield '404 import' => [self::DIRECTOR, 'GET', '/api/imports/IMP-9999', '/api/imports/{id}', 'get', 404];
        yield '400 login' => [null, 'POST', '/api/login', '/api/login', 'post', 400];
    }

    #[DataProvider('errorExamples')]
    public function testEveryErrorExampleIsWhatTheApiAnswers(?string $email, string $method, string $url, string $path, string $verb, int $status): void
    {
        if (null !== $email) {
            $this->loginAs($email);
        }
        $body = 400 === $status && 'post' === $verb ? '{bad' : ('/api/login' === $url ? '{"email":"inconnu@example.invalid","password":"mot-de-passe-fictif-0123"}' : '');
        $this->client->request($method, $url, [], [], ['CONTENT_TYPE' => 'application/json'], $body);
        self::assertResponseStatusCodeSame($status);
        $live = $this->json();
        $example = self::arrayAt($this->operation($path, $verb), 'responses', (string) $status, 'content', 'application/problem+json', 'example');

        // The import's own 404 carries the French sentence that names the import: the example shows its shape.
        unset($live['detail'], $example['detail']);
        self::assertSame($example, $live);
    }

    public function testTheTooManyAttemptsExampleHasTheShapeOfTheLiveAnswer(): void
    {
        $attempts = 0;
        do {
            $this->client->jsonRequest('POST', '/api/login', ['email' => 'inconnu@example.invalid', 'password' => 'mot-de-passe-fictif-0123']);
        } while (429 !== $this->client->getResponse()->getStatusCode() && ++$attempts < 8);
        $live = $this->json();
        $example = self::arrayAt($this->operation('/api/login', 'post'), 'responses', '429', 'content', 'application/problem+json', 'example');

        self::assertSame(array_keys($example), array_keys($live));
        self::assertSame($example['type'], $live['type']);
        self::assertSame($example['title'], $live['title']);
    }

    public function testEveryOperationIsDescribedWithItsAccessItsExamplesAndItsErrors(): void
    {
        $contract = $this->contract();
        $count = 0;
        foreach (self::arrayAt($contract, 'paths') as $path => $item) {
            self::assertIsArray($item);
            foreach (array_intersect_key($item, array_flip(['get', 'post', 'put', 'patch', 'delete'])) as $verb => $operation) {
                self::assertIsArray($operation);
                $this->assertDescribed("$verb $path", $operation);
                $this->assertAccessIsDeclared("$verb $path", $operation);
                ++$count;
            }
        }
        self::assertGreaterThanOrEqual(9, $count);
        self::assertSame('object', self::at($contract, 'components', 'schemas', 'Probleme', 'type'));
    }

    /**
     * The security of an operation, and the 401 and 403 that go with it (login answers 401 for bad
     * credentials), say the same as the sentence of its description.
     *
     * @param array<mixed> $operation
     */
    private function assertAccessIsDeclared(string $name, array $operation): void
    {
        self::assertSame('post /api/login' === $name ? [] : [['session' => []]], $operation['security'] ?? null, "$name: security");
        $responses = self::arrayAt($operation, 'responses');
        self::assertArrayHasKey('401', $responses, "$name: 401");
        self::assertSame(str_contains(self::text($operation['description'] ?? ''), 'du directeur'), isset($responses['403']), "$name: 403");
    }

    /** @param array<mixed> $operation */
    private function assertDescribed(string $name, array $operation): void
    {
        self::assertNotEmpty($operation['summary'] ?? '', "$name: summary");
        self::assertStringContainsString('Authentification :', self::text($operation['description'] ?? ''), "$name: authentication");
        foreach (self::optionalArray($operation, 'parameters') as $parameter) {
            self::assertIsArray($parameter);
            self::assertNotEmpty($parameter['description'] ?? '', "$name: parameter " . self::text($parameter['name'] ?? ''));
        }
        foreach (self::optionalArray(self::optionalArray($operation, 'requestBody'), 'content') as $type => $media) {
            // The JSON-LD variant only serves the API entry point; the examples are on the formats a client sends.
            'application/ld+json' === $type || self::assertArrayHasKey('example', self::arrayAt($media), "$name: request example of $type");
        }
        foreach (self::arrayAt($operation, 'responses') as $status => $response) {
            $this->assertResponse("$name $status", (int) $status, self::arrayAt($response));
        }
    }

    /** @param array<mixed> $response */
    private function assertResponse(string $name, int $status, array $response): void
    {
        if ($status >= 400) {
            $example = self::arrayAt($response, 'content', 'application/problem+json', 'example');
            self::assertStringStartsWith('/erreurs/', self::text($example['type'] ?? ''), "$name: stable error type");
            self::assertSame($status, $example['status'] ?? null, "$name: example status");

            return;
        }
        if (isset($response['content'])) {
            self::assertArrayHasKey('example', self::arrayAt($response, 'content', 'application/json'), "$name: response example");
        }
    }

    private function importOneFileWithAnomalies(): void
    {
        $this->clearImports();
        $path = tempnam(sys_get_temp_dir(), 'anomalies-') ?: throw new \RuntimeException('no temporary file');
        file_put_contents($path, "id;collaborateur_id;projet_id;semaine_du;jours;valide\nZA1;C09;P003;2026-07-20;5;oui\nZA2;C10;P099;2026-07-20;5;oui\nZA1;C09;P003;2026-07-20;5;oui\nZA3; c11 ;p003;2026-07-20;5;oui\nZA4;C12;P003;2026-13-45;5;oui\n");
        self::getContainer()->get(ImportService::class)->import(new ImportSubmission('temps', $path, 'temps.csv', 'U09', new \DateTimeImmutable()));
        unlink($path);
    }

    private function clearImports(): void
    {
        $this->connection()->executeStatement("DELETE FROM temps WHERE id LIKE 'ZA%'");
        $this->connection()->executeStatement('TRUNCATE anomalies, import_findings, imports RESTART IDENTITY CASCADE');
    }

    /** @return array<mixed> */
    private function operation(string $path, string $verb): array
    {
        return self::arrayAt($this->contract(), 'paths', $path, $verb);
    }

    /** @return array<mixed> */
    private function contract(): array
    {
        $this->client->request('GET', '/api/docs.jsonopenapi');
        self::assertResponseIsSuccessful();

        return $this->json();
    }

    /** @return array<mixed> */
    private static function example(string $file): array
    {
        return self::arrayAt(json_decode((string) file_get_contents(self::EXAMPLES . "/$file.json"), true, 512, JSON_THROW_ON_ERROR));
    }

    /** Walks a decoded document, asserting that each step exists and is an array, and returns what is at the end. */
    private static function at(mixed $document, string|int ...$path): mixed
    {
        foreach ($path as $key) {
            self::assertIsArray($document, "no array before `$key`");
            self::assertArrayHasKey($key, $document, "missing `$key`");
            $document = $document[$key];
        }

        return $document;
    }

    /**
     * @param array<mixed> $document
     *
     * @return array<mixed>
     */
    private static function optionalArray(array $document, string $key): array
    {
        $found = $document[$key] ?? [];
        self::assertIsArray($found);

        return $found;
    }

    /** @return array<mixed> */
    private static function arrayAt(mixed $document, string|int ...$path): array
    {
        $found = self::at($document, ...$path);
        self::assertIsArray($found);

        return $found;
    }
}
