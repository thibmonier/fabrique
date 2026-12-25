<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Tests\Acces\AccesWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * US-034 / TASK-057, FR-027, FR-029: every error the API renders is an RFC 9457 problem document
 * (`application/problem+json`, which obsoletes the RFC 7807 that architecture/api.md still cites)
 * whose `type` is one of the stable URIs of that table, and which never carries an execution trace
 * (rule 11, A10). The test environment runs with debug on, the mode in which a framework default
 * would show a trace: if none shows here, none shows in production.
 */
final class ProblemDetailsTest extends AccesWebTestCase
{
    private const array LEAKS = ['trace', 'file', 'line', 'class', 'previous', 'message'];

    /** @return iterable<string, array{?string, string, string, string, int, string}> */
    public static function errors(): iterable
    {
        $json = '{"email":"inconnu@example.invalid","password":"mot-de-passe-fictif-0123"}';
        yield '400 unreadable body' => [null, 'POST', '/api/login', '{bad', 400, '/erreurs/requete-invalide'];
        yield '401 not signed in' => [null, 'GET', '/api/projets', '', 401, '/erreurs/identifiants-invalides'];
        yield '401 wrong credentials' => [null, 'POST', '/api/login', $json, 401, '/erreurs/identifiants-invalides'];
        yield '403 daily cost for a manager' => [self::MANAGER_C01, 'GET', '/api/couts-profils', '', 403, '/erreurs/acces-refuse'];
        yield '403 import for a manager' => [self::MANAGER_C01, 'GET', '/api/imports/IMP-0001', '', 403, '/erreurs/acces-refuse'];
        yield '404 hidden project' => [self::MANAGER_C01, 'GET', '/api/projets/P005', '', 404, '/erreurs/introuvable'];
        yield '404 unknown path' => [self::MANAGER_C01, 'GET', '/api/nope', '', 404, '/erreurs/introuvable'];
        yield '404 unknown import' => [self::DIRECTOR, 'GET', '/api/imports/IMP-9999', '', 404, '/erreurs/introuvable'];
        yield '405 method not allowed' => [self::MANAGER_C01, 'DELETE', '/api/projets', '', 405, '/erreurs/methode-non-autorisee'];
    }

    #[DataProvider('errors')]
    public function testEveryErrorIsAProblemDocumentOfAStableType(?string $email, string $method, string $path, string $body, int $status, string $type): void
    {
        if (null !== $email) {
            $this->loginAs($email);
        }

        $this->client->request($method, $path, [], [], ['CONTENT_TYPE' => 'application/json'], $body);

        self::assertResponseStatusCodeSame($status);
        $this->assertProblem($status, $type);
    }

    public function testTooManyLoginAttemptsAnswers429WithTheDelayToWait(): void
    {
        $attempts = 0;
        do {
            $this->client->jsonRequest('POST', '/api/login', ['email' => 'inconnu@example.invalid', 'password' => 'mot-de-passe-fictif-0123']);
        } while (429 !== $this->client->getResponse()->getStatusCode() && ++$attempts < 8);

        self::assertResponseStatusCodeSame(429);
        $problem = $this->assertProblem(429, '/erreurs/trop-de-tentatives');
        self::assertIsInt($problem['retry_after']);
    }

    public function testRefusedImportFileAnswers422WithOneViolationPerField(): void
    {
        $this->loginAs(self::DIRECTOR);

        $this->client->request('POST', '/api/imports', ['type' => 'temps'], [], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(422);
        $problem = $this->assertProblem(422, '/erreurs/validation');
        self::assertIsArray($problem['violations']);
        self::assertNotEmpty($problem['violations']);
    }

    public function testAnImportThatDoesNotExistNamesItInFrench(): void
    {
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', '/api/imports/IMP-9999');

        self::assertSame('Import introuvable : IMP-9999.', $this->assertProblem(404, '/erreurs/introuvable')['detail']);
    }

    public function testAMethodNotAllowedStillTellsWhichMethodsAre(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('DELETE', '/api/projets');

        self::assertSame('GET', $this->client->getResponse()->headers->get('Allow'));
    }

    public function testAnUnexpectedFailureAnswers500AndNamesNothingOfItsCause(): void
    {
        $event = new ExceptionEvent(
            self::getContainer()->get('http_kernel'),
            Request::create('/api/projets'),
            HttpKernelInterface::MAIN_REQUEST,
            new \RuntimeException('SQLSTATE[08006] secret internals in /app/src/Projet/Secret.php'),
        );

        self::getContainer()->get('event_dispatcher')->dispatch($event, KernelEvents::EXCEPTION);

        $response = $event->getResponse();
        self::assertNotNull($response);
        self::assertSame(500, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->headers->get('Content-Type'));
        $body = (string) $response->getContent();
        self::assertStringNotContainsString('SQLSTATE', $body);
        self::assertStringNotContainsString('/app/', $body);
        $problem = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($problem);
        self::assertSame('/erreurs/erreur-interne', $problem['type'] ?? null);
    }

    /** @return array<mixed> */
    private function assertProblem(int $status, string $type): array
    {
        $response = $this->client->getResponse();
        self::assertStringStartsWith('application/problem+json', (string) $response->headers->get('Content-Type'));
        $problem = $this->json();

        self::assertSame($type, $problem['type']);
        self::assertSame($status, $problem['status']);
        self::assertIsString($problem['title']);
        self::assertNotSame('', $problem['title']);
        foreach (self::LEAKS as $member) {
            self::assertArrayNotHasKey($member, $problem, "a problem document must not carry `$member`");
        }
        $raw = (string) $response->getContent();
        foreach (['vendor/', '/app/', 'Stack trace', 'No route found', 'Symfony\\'] as $internal) {
            self::assertStringNotContainsString($internal, $raw);
        }

        return $problem;
    }
}
