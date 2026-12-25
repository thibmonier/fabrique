<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A profile with no daily rate must surface as an alert on the screen and in the API, never as a
 * 500. Before this, loading the sheet of such a project raised an exception (docs/02, PRJ-04).
 */
final class MissingDailyRateTest extends AccesWebTestCase
{
    /** @return iterable<string, array{string}> */
    public static function channels(): iterable
    {
        yield 'screen' => ['/projets/P001'];
        yield 'API' => ['/api/projets/P001'];
    }

    #[DataProvider('channels')]
    public function testTheChannelAnswersInsteadOfFailing(string $path): void
    {
        $this->dropTheRatesOfAProfileThatHasTimeOnP001();
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', $path);

        self::assertResponseIsSuccessful();
    }

    public function testTheScreenAsksForTheCorrection(): void
    {
        $this->dropTheRatesOfAProfileThatHasTimeOnP001();
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', '/projets/P001');

        self::assertSelectorTextContains('body', 'Corriger le coût journalier du profil concerné');
    }

    public function testTheApiNamesTheReasonWithoutExposingTheHole(): void
    {
        $this->dropTheRatesOfAProfileThatHasTimeOnP001();
        $this->apiLogin(self::MANAGER_C01);

        $this->client->request('GET', '/api/projets/P001');

        self::assertResponseIsSuccessful();
        $indicators = $this->json()['indicateurs'];
        self::assertIsArray($indicators);
        $soldMargin = $indicators['marge_vendue'];
        self::assertIsArray($soldMargin);
        self::assertFalse($soldMargin['calculable']);
        self::assertNull($soldMargin['valeur']);
        self::assertSame('orange', $indicators['statut_minimal']);
        $requests = $indicators['demandes'];
        self::assertIsArray($requests);
        self::assertContains('Corriger le coût journalier du profil concerné dans le référentiel.', $requests);
    }

    protected function tearDown(): void
    {
        // The deletion below is a hole punched in shared fixtures. Without this rollback it leaks
        // into every later test: ProjectSheetTest then saw P001 carrying a correction notice.
        if ($this->connection()->isTransactionActive()) {
            $this->connection()->rollBack();
        }

        parent::tearDown();
    }

    private function dropTheRatesOfAProfileThatHasTimeOnP001(): void
    {
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("DELETE FROM couts_profils WHERE profil = 'QA'");
    }
}
