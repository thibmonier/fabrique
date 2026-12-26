<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Integration\Import\ImportService;
use App\Integration\Import\ImportSubmission;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-004 x US-008, FR-023 / FR-028, TASK-053: the anomaly report of an import names collaborators and
 * projects, so it obeys the right of the data it describes: Action::ImportData, the director's. The screen
 * and the API are asked the same questions of the same import, and each gate is shown by mutation (README of
 * the sprint) to be the one that refuses. Runs on the fictional dataset; the import is IMP-0001.
 */
final class ImportReportAccessTest extends AccesWebTestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE anomalies, import_findings, imports RESTART IDENTITY CASCADE');
        $this->file = tempnam(sys_get_temp_dir(), 'report-access-') ?: throw new \RuntimeException('no temporary file');
        file_put_contents($this->file, "id;collaborateur_id;projet_id;semaine_du;jours;valide\nZR1;C09;P003;2026-07-20;5;oui\nZR2;C10;P099;2026-07-20;5;oui\n");
        self::getContainer()->get(ImportService::class)->import(new ImportSubmission('temps', $this->file, 'temps.csv', 'U09', new \DateTimeImmutable()));
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        $this->connection()->executeStatement("DELETE FROM temps WHERE id LIKE 'ZR%'");
        $this->connection()->executeStatement('TRUNCATE anomalies, import_findings, imports RESTART IDENTITY CASCADE');
        parent::tearDown();
    }

    /** @return iterable<string, array{?string, string, string, int}> */
    public static function readers(): iterable
    {
        // [screen, api, [anonymous, C01, C02, director]]: the screen redirects an anonymous visitor to the login form, which is its 401.
        $operations = [
            'report of an existing import' => ['/imports/IMP-0001', '/api/anomalies?import=IMP-0001', [401, 403, 403, 200]],
            'report of an import that does not exist' => ['/imports/IMP-9999', '/api/anomalies?import=IMP-9999', [401, 403, 403, 404]],
        ];
        $actors = ['anonymous' => null, 'C01' => self::MANAGER_C01, 'C02' => self::MANAGER_C02, 'director' => self::DIRECTOR];
        foreach ($operations as $name => [$screen, $api, $expected]) {
            $i = 0;
            foreach ($actors as $label => $email) {
                yield "$name / $label" => [$email, $screen, $api, $expected[$i++]];
            }
        }
    }

    #[DataProvider('readers')]
    public function testScreenAndApiRefuseAndAcceptTheSameActors(?string $email, string $screen, string $api, int $expected): void
    {
        if (null !== $email) {
            $this->loginAs($email);
        }

        $this->client->request('GET', $api);
        $apiStatus = $this->client->getResponse()->getStatusCode();
        $this->client->request('GET', $screen);

        self::assertSame($expected, $apiStatus, 'API');
        self::assertSame($expected, $this->screenStatus(), 'screen');
    }

    /** @return iterable<string, array{string}> */
    public static function managers(): iterable
    {
        yield 'C01, whose projects the import names' => [self::MANAGER_C01];
        yield 'C02' => [self::MANAGER_C02];
    }

    #[DataProvider('managers')]
    public function testAManagerLearnsNothingFromTheRefusal(string $email): void
    {
        $this->loginAs($email);

        $this->client->request('GET', '/api/anomalies?import=IMP-0001');
        $existing = (string) $this->client->getResponse()->getContent();
        $this->client->request('GET', '/api/anomalies?import=IMP-9999');
        $missing = (string) $this->client->getResponse()->getContent();
        $this->client->request('GET', '/imports/IMP-0001');
        $screen = (string) $this->client->getResponse()->getContent();

        self::assertSame($existing, $missing, 'an import that exists and one that does not are refused alike');
        foreach ([$existing, $screen] as $body) {
            self::assertDoesNotMatchRegularExpression('/P099|C09|C10|ZR1|ZR2|temps\.csv|IMP-0001/', $body, 'nothing of the import reaches a manager');
        }
    }

    public function testEveryRefusalOfTheReportIsJournalled(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', '/api/anomalies?import=IMP-0001');
        $this->client->request('GET', '/imports/IMP-0001');

        $details = $this->connection()->fetchFirstColumn("SELECT detail FROM journal_acces WHERE evenement = 'acces_refuse' ORDER BY id");
        self::assertSame(['import.run: 403', 'import.run: 403'], $details);
    }

    public function testTheCrossOriginRuleDoesNotBlockAReadingByTheDirector(): void
    {
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', '/api/anomalies?import=IMP-0001', server: ['HTTP_ORIGIN' => 'https://autre.example']);

        self::assertResponseStatusCodeSame(200);
    }

    public function testNoDailyCostAppearsInTheReportOnEitherChannel(): void
    {
        // The cost of a day (data/couts_profils.csv: 410) is the most sensitive figure of the prototype;
        // the report talks about lines and identifiers, never about money. A manager cannot read it at all.
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', '/api/anomalies?import=IMP-0001');
        $api = (string) $this->client->getResponse()->getContent();
        $this->client->request('GET', '/imports/IMP-0001');
        $screen = (string) $this->client->getResponse()->getContent();

        self::assertDoesNotMatchRegularExpression('/\b410\b|cout_journalier|coût journalier|€/iu', $api);
        $main = (string) $this->client->getCrawler()->filter('main')->html();
        self::assertDoesNotMatchRegularExpression('/\b410\b|cout_journalier|coût journalier|€/iu', $main);
        self::assertNotSame('', $screen);
    }

    private function screenStatus(): int
    {
        $response = $this->client->getResponse();
        if (302 === $response->getStatusCode()) {
            self::assertStringEndsWith('/connexion', (string) $response->headers->get('Location'));

            return 401;
        }

        return $response->getStatusCode();
    }
}
