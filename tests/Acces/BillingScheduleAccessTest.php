<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\Decision;
use App\Acces\Entity\Utilisateur;
use App\Acces\Http\AccessRefusedException;
use App\Tests\Web\ExpectedBilling;
use App\Web\Portfolio\BillingScheduleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * US-012 / NFR-004, ACC-10: the billing schedule carries invoiced amounts, financial information
 * of the project. A project manager reads the schedule of their own projects only; the director
 * reads them all. What is not theirs is a plain 404, identical to a project that does not exist,
 * on the screen and in the API, and no amount leaks through a count or a total.
 * Project P004 belongs to C01, P005 to C02.
 *
 * The mutations that prove these tests protect something are listed in the report of the sprint.
 */
final class BillingScheduleAccessTest extends AccesWebTestCase
{
    /** @return iterable<string, array{string}> */
    public static function channels(): iterable
    {
        yield 'screen' => ['/echeancier/%s'];
        yield 'API' => ['/api/projets/%s/echeances'];
    }

    #[DataProvider('channels')]
    public function testTheManagerReadsTheScheduleOfTheirOwnProject(string $url): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', sprintf($url, 'P004'));

        self::assertResponseIsSuccessful();
        self::assertStringContainsString(ExpectedBilling::schedule('P004')[0]['libelle'], (string) $this->client->getResponse()->getContent());
    }

    #[DataProvider('channels')]
    public function testTheDirectorReadsTheScheduleOfAnyProject(string $url): void
    {
        $this->loginAs(self::DIRECTOR);

        foreach (['P004', 'P005'] as $project) {
            $this->client->request('GET', sprintf($url, $project));
            self::assertResponseIsSuccessful($project);
        }
    }

    #[DataProvider('channels')]
    public function testTheScheduleOfAnotherManagersProjectIsA404ThatLeaksNoAmount(string $url): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', sprintf($url, 'P005'));
        $body = (string) $this->client->getResponse()->getContent();

        self::assertResponseStatusCodeSame(404);
        foreach (['P005', 'Mise en production', '72576', '72 576', 'facture', 'Facturé', 'alerte'] as $leak) {
            self::assertStringNotContainsString($leak, $body, "a hidden schedule must not reveal {$leak}");
        }
    }

    #[DataProvider('channels')]
    public function testAHiddenScheduleAndAMissingOneAnswerTheSame(string $url): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', sprintf($url, 'P005'));
        $hidden = self::withoutNonces((string) $this->client->getResponse()->getContent());
        $this->client->request('GET', sprintf($url, 'P999'));
        $missing = self::withoutNonces((string) $this->client->getResponse()->getContent());

        self::assertSame($missing, $hidden);
    }

    /** @return iterable<string, array{string}> */
    public static function anonymousReads(): iterable
    {
        yield 'screen' => ['/echeancier/P004'];
        yield 'API' => ['/api/projets/P004/echeances'];
    }

    #[DataProvider('anonymousReads')]
    public function testNobodyReadsAScheduleWithoutASession(string $url): void
    {
        $this->client->request('GET', $url);

        self::assertContains($this->client->getResponse()->getStatusCode(), [302, 401]);
        self::assertStringNotContainsString('Revue trimestrielle', (string) $this->client->getResponse()->getContent());
    }

    /** The list of all schedules is cut to the scope before anything is read: no row, no project name, no count of another's. */
    public function testTheListOfSchedulesHoldsOnlyTheProjectsOfTheManager(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/echeancier');
        $body = (string) $this->client->getResponse()->getContent();

        self::assertResponseIsSuccessful();
        self::assertSame(['P001', 'P002', 'P003', 'P004'], $crawler->filter('[data-schedule]')->extract(['data-schedule']));
        foreach (['P005', 'API logistique', 'P008'] as $leak) {
            self::assertStringNotContainsString($leak, $body, "the schedule of another manager's project must not appear: {$leak}");
        }
    }

    public function testTheDirectorSeesTheScheduleOfTheTwelveProjects(): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', '/echeancier');

        self::assertCount(12, $crawler->filter('[data-schedule]'));
    }

    /**
     * The repository is the door the exports will use: it refuses by itself, with no HTTP rule in
     * front of it, and returns nothing of a project that is not the caller's.
     *
     * @return iterable<string, array{?string, string, Decision}>
     */
    public static function serviceReads(): iterable
    {
        yield 'another manager\'s project' => [self::MANAGER_C01, 'P005', Decision::NotFound];
        yield 'unknown project' => [self::MANAGER_C01, 'P999', Decision::NotFound];
        yield 'nobody, own project' => [null, 'P004', Decision::Unauthenticated];
    }

    #[DataProvider('serviceReads')]
    public function testTheRepositoryRefusesByItself(?string $email, string $project, Decision $expected): void
    {
        if (null !== $email) {
            $this->actAs($email);
        }

        try {
            self::getContainer()->get(BillingScheduleRepository::class)->forProject($project);
            self::fail('The billing schedule should have been refused.');
        } catch (AccessRefusedException $refusal) {
            self::assertSame($expected, $refusal->decision);
        }
    }

    public function testTheRepositoryAnswersTheOwnerOfTheProject(): void
    {
        $this->actAs(self::MANAGER_C01);

        $view = self::getContainer()->get(BillingScheduleRepository::class)->forProject('P004');

        self::assertSame('P004', $view->projectId);
        self::assertCount(count(ExpectedBilling::schedule('P004')), $view->lines);
    }

    /** The list is built from the visible projects only: a count of rows would reveal another's. */
    public function testTheListOfTheManagerIsBuiltFromTheirProjectsOnly(): void
    {
        $this->actAs(self::MANAGER_C01);

        $views = self::getContainer()->get(BillingScheduleRepository::class)->visible();

        self::assertSame(['P001', 'P002', 'P003', 'P004'], array_map(static fn($v): string => $v->projectId, $views));
    }

    private function actAs(string $email): void
    {
        $user = self::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(Utilisateur::class, $user);
        self::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    }

    private static function withoutNonces(string $html): string
    {
        return (string) preg_replace('/ nonce="[^"]*"/', '', $html);
    }
}
