<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Domain\Actor;
use App\Acces\Domain\Role;
use App\Tests\Web\ExpectedStaffing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-013 / TASK-097, PRJ-08, NFR-004, NFR-007: the staffing names people and says when they are
 * away, so its scope is a right, checked on the screen and in the API alike. C01 owns P001 to P004,
 * C02 owns P005 to P007, the director sees the twelve. Nobody outside the scope appears: not as a
 * row, not in a total, not in an error. These tests fail when the scope filter is removed from
 * StaffingService, which is how the rights are proved (see the report of the story).
 */
final class StaffingAccessTest extends AccesWebTestCase
{
    private const ALL = ['P001', 'P002', 'P003', 'P004', 'P005', 'P006', 'P007', 'P008', 'P009', 'P010', 'P011', 'P012'];
    private const SCOPES = [
        self::MANAGER_C01 => ['P001', 'P002', 'P003', 'P004'],
        self::MANAGER_C02 => ['P005', 'P006', 'P007'],
        self::DIRECTOR => self::ALL,
    ];
    private const OUTSIDE = [self::MANAGER_C01 => 'chef_C01', self::MANAGER_C02 => 'chef_C02'];

    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
    }

    protected function tearDown(): void
    {
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        parent::tearDown();
    }

    /** @return iterable<string, array{string}> */
    public static function actors(): iterable
    {
        yield 'C01' => [self::MANAGER_C01];
        yield 'C02' => [self::MANAGER_C02];
        yield 'director' => [self::DIRECTOR];
    }

    #[DataProvider('actors')]
    public function testTheScreenShowsExactlyTheProjectsOfTheProfile(string $email): void
    {
        $this->loginAs($email);

        $crawler = $this->client->request('GET', '/staffing');

        self::assertSame(self::SCOPES[$email], $crawler->filter('section[data-project]')->extract(['data-project']));
    }

    #[DataProvider('actors')]
    public function testTheApiAnswersTheProjectsOfTheProfileAndNotFoundForTheOthers(string $email): void
    {
        $this->loginAs($email);

        foreach (self::ALL as $id) {
            $this->client->request('GET', "/api/projets/$id/staffing");
            self::assertSame(\in_array($id, self::SCOPES[$email], true) ? 200 : 404, $this->client->getResponse()->getStatusCode(), "$email, $id");
        }
    }

    #[DataProvider('actors')]
    public function testTheTotalsOfTheScreenCoverOnlyTheProjectsOfTheProfile(string $email): void
    {
        $this->loginAs($email);
        $profile = self::OUTSIDE[$email] ?? 'directeur';

        $crawler = $this->client->request('GET', '/staffing');

        foreach (ExpectedStaffing::weeks() as $week) {
            $expected = ExpectedStaffing::total($profile, $week);
            $absences = trim($crawler->filter(sprintf('[data-total] tr[data-row="absences"] td[data-week="%s"]', $week))->text());
            self::assertSame(ExpectedStaffing::days($expected['absences']), $absences, "absence total of $email, $week");
        }
    }

    /** @return iterable<string, array{string}> */
    public static function managers(): iterable
    {
        yield 'C01' => [self::MANAGER_C01];
        yield 'C02' => [self::MANAGER_C02];
    }

    #[DataProvider('managers')]
    public function testNobodyOutsideTheTeamsOfTheManagerAppearsOnEitherChannel(string $email): void
    {
        $this->loginAs($email);
        $strangers = ExpectedStaffing::outsideScope(self::OUTSIDE[$email]);
        self::assertNotSame([], $strangers, 'the dataset must hold absent people outside this scope, or the test proves nothing');

        $pages = [(string) $this->client->request('GET', '/staffing')->filter('main')->text()];
        foreach (self::ALL as $id) {
            $this->client->request('GET', "/api/projets/$id/staffing");
            $pages[] = (string) $this->client->getResponse()->getContent();
            $this->client->request('GET', "/staffing/$id");
            $pages[] = (string) $this->client->getResponse()->getContent();
        }
        foreach ($strangers as $name) {
            self::assertStringNotContainsString($name, implode("\n", $pages), "$name is on no team of $email");
        }
    }

    public function testStaffingIsGrantedByItsOwnRightAndScopedByIt(): void
    {
        $policy = new AccessPolicy();

        self::assertSame(['C01'], $policy->visibleOwners(new Actor('U01', Role::ChefDeProjet, 'C01'), Action::StaffingView));
        self::assertNull($policy->visibleOwners(new Actor('U09', Role::Directeur, null), Action::StaffingView));
        self::assertSame([], $policy->visibleOwners(new Actor('U10', Role::ChefDeProjet, null), Action::StaffingView));
        self::assertSame([], $policy->visibleOwners(null, Action::StaffingView));
    }

    /** @return iterable<string, array{string}> */
    public static function channels(): iterable
    {
        yield 'screen' => ['/staffing'];
        yield 'API' => ['/api/projets/P001/staffing'];
    }

    #[DataProvider('channels')]
    public function testAnonymousVisitorGetsNoStaffing(string $path): void
    {
        $this->client->request('GET', $path);

        self::assertContains($this->client->getResponse()->getStatusCode(), [302, 401]);
        self::assertStringNotContainsString('Adrien Lestic', (string) $this->client->getResponse()->getContent());
    }
}
