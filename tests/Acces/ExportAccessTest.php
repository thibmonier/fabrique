<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\Decision;
use App\Acces\Entity\Utilisateur;
use App\Acces\Http\AccessRefusedException;
use App\Finance\Cost\CostFilter;
use App\Web\Portfolio\PortfolioService;
use App\Web\Portfolio\ProjectIndicatorsService;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * US-034 / TASK-059, CLAUDE.md rule 5: rights are the same for the screen, the API and the exports.
 *
 * THERE IS NO EXPORT YET: nothing in src/, templates/ or the routes produces a file (the word
 * appears only in comments, and in docs/05 for a journal of exports to come). So this test does not
 * exercise an export. It exercises what any export must read through, the services that the
 * screen and the API already share (PortfolioService, ProjectIndicatorsService), called with no
 * HTTP in front of them: a channel born later cannot rely on a guard that only the HTTP path has.
 * When an export is built, it joins ChannelParityTest and the cases below describe what it must match.
 *
 * Each rule is proven by mutation: remove the gate in the service, one test here fails (see the
 * report of the sprint). Project P001 belongs to C01, P005 to C02.
 */
final class ExportAccessTest extends AccesWebTestCase
{
    /** @return iterable<string, array{string, int}> */
    public static function visibleToEach(): iterable
    {
        yield 'project manager C01' => [self::MANAGER_C01, 4];
        yield 'project manager C02' => [self::MANAGER_C02, 3];
        yield 'director' => [self::DIRECTOR, 12];
    }

    #[DataProvider('visibleToEach')]
    public function testWhatAnExportReadsListsExactlyTheProjectsOfTheScreen(string $email, int $count): void
    {
        $this->loginAs($email);
        $crawler = $this->client->request('GET', '/accueil');
        $screenIds = $crawler->filter('tbody a[href^="/projets/"]')->each(static fn($a): string => substr((string) $a->attr('href'), strlen('/projets/')));
        $this->actAs($email);

        $exportIds = array_map(static fn($p): string => $p->id, $this->portfolio()->visibleProjects()->projects);

        self::assertCount($count, $exportIds);
        self::assertSame($screenIds, $exportIds);
    }

    #[DataProvider('visibleToEach')]
    public function testTheTotalsAnExportReadsAreTheOnesOfTheScreen(string $email, int $count): void
    {
        $this->loginAs($email);
        $crawler = $this->client->request('GET', '/accueil');
        $this->actAs($email);

        $visible = $this->portfolio()->visibleProjects();

        self::assertCount($count, $visible->projects);
        // The screen groups thousands with spaces: compare the digits only.
        self::assertStringContainsString((string) (int) $visible->soldDays, (string) preg_replace('/\D/u', '', $crawler->filter('tfoot')->text()));
    }

    /** @return iterable<string, array{?string, string, Decision}> */
    public static function refusedReads(): iterable
    {
        yield 'nobody: the list' => [null, 'list', Decision::Unauthenticated];
        yield 'nobody: a project' => [null, 'project:P001', Decision::Unauthenticated];
        yield 'nobody: daily costs' => [null, 'costs', Decision::Unauthenticated];
        yield 'nobody: cost total' => [null, 'total:', Decision::Unauthenticated];
        yield 'nobody: indicators' => [null, 'indicators:P001', Decision::Unauthenticated];
        yield 'manager: another manager\'s project' => [self::MANAGER_C01, 'project:P005', Decision::NotFound];
        yield 'manager: a project that does not exist' => [self::MANAGER_C01, 'project:P999', Decision::NotFound];
        yield 'manager: daily costs' => [self::MANAGER_C01, 'costs', Decision::Forbidden];
        yield 'manager: cost total of another manager\'s project' => [self::MANAGER_C01, 'total:P005', Decision::NotFound];
        yield 'manager: indicators of another manager\'s project' => [self::MANAGER_C01, 'indicators:P005', Decision::NotFound];
        yield 'manager: indicators of a missing project' => [self::MANAGER_C01, 'indicators:P999', Decision::NotFound];
        yield 'second manager: indicators of the first one\'s project' => [self::MANAGER_C02, 'indicators:P001', Decision::NotFound];
    }

    #[DataProvider('refusedReads')]
    public function testWhatAnExportReadsRefusesByItselfWithTheDecisionOfTheScreen(?string $email, string $read, Decision $expected): void
    {
        if (null !== $email) {
            $this->actAs($email);
        }

        try {
            $this->read($read);
            self::fail("$read should have been refused.");
        } catch (AccessRefusedException $refusal) {
            self::assertSame($expected, $refusal->decision);
        }
    }

    public function testTheDailyCostIsReadByTheDirectorAndNoOneElse(): void
    {
        $this->loginAs(self::DIRECTOR);
        $crawler = $this->client->request('GET', '/couts-profils');
        $this->actAs(self::DIRECTOR);

        $rates = $this->portfolio()->dailyCostRates();

        self::assertNotEmpty($rates);
        self::assertCount(count($rates), $crawler->filter('tbody tr'));
    }

    public function testATotalThatWouldRevealOnePersonsCostIsMaskedForAnExportToo(): void
    {
        $this->actAs(self::MANAGER_C01);

        $total = $this->portfolio()->costTotal(new CostFilter(null, null, 'C06', 'P001'))->total;

        self::assertTrue($total->isMasked());
        self::assertNull($total->amountCents);
        self::assertIsString($total->reason);
    }

    public function testTheSameTotalIsUnmaskedForTheDirectorAndEqualsTheApiAnswer(): void
    {
        $this->loginAs(self::DIRECTOR);
        $this->client->request('GET', '/api/couts/total?projet=P001&collaborateur=C06');
        $api = $this->json();
        $this->actAs(self::DIRECTOR);

        $total = $this->portfolio()->costTotal(new CostFilter(null, null, 'C06', 'P001'))->total;

        self::assertFalse($total->isMasked());
        self::assertNotNull($total->amountCents);
        self::assertEquals($api['montant'], $total->amountCents / 100);
    }

    public function testAManagerTotalEqualsTheApiAnswerAndCoversOnlyTheirProjects(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/couts/total?projet=P001');
        $api = $this->json();
        $this->actAs(self::MANAGER_C01);

        $result = $this->portfolio()->costTotal(new CostFilter(null, null, null, 'P001'));

        self::assertNotNull($result->total->amountCents);
        self::assertEquals($api['montant'], $result->total->amountCents / 100);
        self::assertSame($api['jours'], $result->days);
    }

    public function testASearchNarrowsWhatAnExportReadsAndNeverWidensIt(): void
    {
        $this->actAs(self::MANAGER_C01);

        $none = $this->portfolio()->visibleProjects()->matching('logistique');

        self::assertSame([], $none->projects);
        self::assertSame(0.0, $none->soldDays);
    }

    private function read(string $read): mixed
    {
        [$what, $argument] = array_pad(explode(':', $read, 2), 2, '');

        return match ($what) {
            'list' => $this->portfolio()->visibleProjects(),
            'project' => $this->portfolio()->project($argument),
            'costs' => $this->portfolio()->dailyCostRates(),
            'total' => $this->portfolio()->costTotal(new CostFilter(null, null, null, '' === $argument ? null : $argument)),
            'indicators' => self::getContainer()->get(ProjectIndicatorsService::class)->forProject($argument),
            default => throw new \LogicException("Unknown read $read."),
        };
    }

    private function portfolio(): PortfolioService
    {
        return self::getContainer()->get(PortfolioService::class);
    }

    private function actAs(string $email): void
    {
        $user = self::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(Utilisateur::class, $user);
        self::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    }
}
