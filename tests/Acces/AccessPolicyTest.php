<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Domain\Actor;
use App\Acces\Domain\Decision;
use App\Acces\Domain\Grant;
use App\Acces\Domain\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * US-008 / ACC-xx, NFR-005, rule 5: the single place where rights are decided, tested without
 * framework or database. Anything not granted is refused, and a project hidden from the actor
 * answers "not found", never "forbidden".
 */
final class AccessPolicyTest extends TestCase
{
    private AccessPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new AccessPolicy();
    }

    /** @return iterable<string, array{Role, Action, Grant}> */
    public static function grants(): iterable
    {
        $table = [
            // action => [project manager, director]
            'project.view' => [Grant::Own, Grant::All],
            'project.margin.view' => [Grant::Own, Grant::All],
            'cost.daily.view' => [Grant::None, Grant::All],
            'remaining_work.read' => [Grant::Own, Grant::All],
            'remaining_work.enter' => [Grant::Own, Grant::None],
            'remaining_work.adjust' => [Grant::None, Grant::All],
            'weekly_point.read' => [Grant::Own, Grant::All],
            'weekly_point.enter' => [Grant::Own, Grant::None],
            'note.read' => [Grant::Own, Grant::All],
            'note.write' => [Grant::Own, Grant::All],
            'arbitration.request' => [Grant::Own, Grant::None],
            'arbitration.answer' => [Grant::None, Grant::All],
            'staffing.view' => [Grant::Own, Grant::All],
            'entity_finance.view' => [Grant::None, Grant::All],
            'import.run' => [Grant::None, Grant::All],
        ];
        foreach ($table as $value => [$manager, $director]) {
            $action = Action::from($value);
            yield "$value / manager" => [Role::ChefDeProjet, $action, $manager];
            yield "$value / director" => [Role::Directeur, $action, $director];
        }
    }

    #[DataProvider('grants')]
    public function testEveryActionHasTheGrantOfTheRightsTable(Role $role, Action $action, Grant $expected): void
    {
        self::assertSame($expected, $this->policy->grant($role, $action));
    }

    public function testTheTableCoversEveryActionSoANewActionCannotBeForgotten(): void
    {
        $covered = array_values(array_unique(array_map(static fn(array $case): string => $case[1]->value, iterator_to_array(self::grants(), false))));

        self::assertEqualsCanonicalizing(array_map(static fn(Action $a): string => $a->value, Action::cases()), $covered);
    }

    public function testAnonymousIsUnauthenticatedWhateverTheAction(): void
    {
        foreach (Action::cases() as $action) {
            self::assertSame(Decision::Unauthenticated, $this->policy->decide(null, $action));
            self::assertSame(Decision::Unauthenticated, $this->policy->decide(null, $action, 'C01'));
        }
    }

    public function testManagerOnOwnProjectIsAllowedWhereTheTableGrantsIt(): void
    {
        self::assertSame(Decision::Allowed, $this->policy->decide($this->manager('C01'), Action::NoteWrite, 'C01'));
        self::assertSame(Decision::Forbidden, $this->policy->decide($this->manager('C01'), Action::ArbitrationAnswer, 'C01'));
    }

    public function testManagerOnAnotherManagersProjectGetsNotFoundNotForbidden(): void
    {
        // Even for an action the manager can never do: the project must not be revealed.
        foreach ([Action::NoteWrite, Action::ArbitrationAnswer] as $action) {
            self::assertSame(Decision::NotFound, $this->policy->decide($this->manager('C01'), $action, 'C02'));
        }
    }

    public function testAnEmptyOwnerIdMatchesNobodyAndAnOwnerlessManagerSeesNothing(): void
    {
        self::assertSame(Decision::NotFound, $this->policy->decide($this->manager('C01'), Action::ProjectView, ''));
        self::assertSame(Decision::NotFound, $this->policy->decide($this->manager(null), Action::ProjectView, 'C01'));
    }

    public function testDirectorSeesEveryProjectButIsStillRefusedWhatTheTableForbids(): void
    {
        $director = new Actor('U09', Role::Directeur, null);

        self::assertSame(Decision::Allowed, $this->policy->decide($director, Action::ProjectView, 'C02'));
        self::assertSame(Decision::Forbidden, $this->policy->decide($director, Action::WeeklyPointEnter, 'C02'));
    }

    public function testActionNotTiedToAProjectIsDecidedOnTheGrantAlone(): void
    {
        self::assertSame(Decision::Forbidden, $this->policy->decide($this->manager('C01'), Action::DailyCostView));
        self::assertSame(Decision::Allowed, $this->policy->decide(new Actor('U09', Role::Directeur, null), Action::DailyCostView));
    }

    public function testVisibleOwnersNeverWidensWhenTheActorIsMissingOrOwnerless(): void
    {
        self::assertSame([], $this->policy->visibleOwners(null));
        self::assertSame([], $this->policy->visibleOwners($this->manager(null)));
        self::assertSame(['C01'], $this->policy->visibleOwners($this->manager('C01')));
        self::assertNull($this->policy->visibleOwners(new Actor('U09', Role::Directeur, null)), 'null means every project');
    }

    private function manager(?string $collaboratorId): Actor
    {
        return new Actor('U01', Role::ChefDeProjet, $collaboratorId);
    }
}
