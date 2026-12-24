<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Domain\Actor;
use App\Acces\Domain\Decision;
use App\Acces\Domain\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * US-008 / FR-028, NFR-005: the rights table of docs/01 ("Utilisateurs"), cell by cell.
 *
 * The expectations below are a literal transcription of that table, written independently of the
 * policy: if the policy and the table diverge, this fails. Columns: not authenticated, project
 * manager who owns the project, project manager who does not, director.
 * U = unauthenticated (401), A = allowed, F = forbidden (403), N = not found (404).
 */
final class PermissionMatrixTest extends TestCase
{
    private const OWNER = 'C01';

    private const CODES = ['U' => Decision::Unauthenticated, 'A' => Decision::Allowed, 'F' => Decision::Forbidden, 'N' => Decision::NotFound];

    /** @var array<string, array{string, string, string, string}> action => [anonymous, owner, other manager, director] */
    private const PROJECT_SCOPED = [
        'project.view' => ['U', 'A', 'N', 'A'],                // "Projets visibles: les siens / tous"
        'project.margin.view' => ['U', 'A', 'N', 'A'],         // "Marge d'un projet: les siens / tous"
        'remaining_work.read' => ['U', 'A', 'N', 'A'],         // "Reste à faire: lecture..."
        'remaining_work.enter' => ['U', 'A', 'N', 'F'],        // "...saisie sur les siens" / director: no entry
        'remaining_work.adjust' => ['U', 'F', 'N', 'A'],       // director only: "ajustement tracé"
        'weekly_point.read' => ['U', 'A', 'N', 'A'],           // director: "Lecture"
        'weekly_point.enter' => ['U', 'A', 'N', 'F'],          // "Saisie sur les siens" / director: read only
        'note.read' => ['U', 'A', 'N', 'A'],
        'note.write' => ['U', 'A', 'N', 'A'],
        'arbitration.request' => ['U', 'A', 'N', 'F'],         // "Demande" / director answers
        'arbitration.answer' => ['U', 'F', 'N', 'A'],
        'staffing.view' => ['U', 'A', 'N', 'A'],               // "Équipes de ses projets / toute l'entité"
    ];

    /** @var array<string, array{string, string, string}> action => [anonymous, project manager, director] */
    private const ENTITY_WIDE = [
        'cost.daily.view' => ['U', 'F', 'A'],                  // "Coût journalier par profil: non / oui"
        'entity_finance.view' => ['U', 'F', 'A'],              // "Finances de l'entité: non / oui"
        'import.run' => ['U', 'F', 'A'],                       // not in docs/01: director only, to be confirmed (see AccessPolicy)
    ];

    /** @return iterable<string, array{string, string, Decision}> */
    public static function projectScopedCases(): iterable
    {
        $who = ['anonymous', 'owner', 'other manager', 'director'];
        foreach (self::PROJECT_SCOPED as $action => $codes) {
            foreach ($codes as $i => $code) {
                yield sprintf('%s / %s (ACC-%s)', $action, $who[$i], 'FR-028') => [$action, $who[$i], self::CODES[$code]];
            }
        }
    }

    /** @return iterable<string, array{string, string, Decision}> */
    public static function entityWideCases(): iterable
    {
        $who = ['anonymous', 'owner', 'director'];
        foreach (self::ENTITY_WIDE as $action => $codes) {
            foreach ($codes as $i => $code) {
                yield sprintf('%s / %s', $action, $who[$i]) => [$action, $who[$i], self::CODES[$code]];
            }
        }
    }

    #[DataProvider('projectScopedCases')]
    public function testProjectScopedActionFollowsTheRightsTable(string $action, string $who, Decision $expected): void
    {
        $decision = (new AccessPolicy())->decide($this->actor($who), Action::from($action), self::OWNER);

        self::assertSame($expected, $decision);
    }

    #[DataProvider('entityWideCases')]
    public function testEntityWideActionFollowsTheRightsTable(string $action, string $who, Decision $expected): void
    {
        $decision = (new AccessPolicy())->decide($this->actor($who), Action::from($action), null);

        self::assertSame($expected, $decision);
    }

    public function testEveryActionIsCoveredByTheMatrixSoNewOnesCannotSlipThroughUntested(): void
    {
        $covered = [...array_keys(self::PROJECT_SCOPED), ...array_keys(self::ENTITY_WIDE)];
        $declared = array_map(static fn(Action $a): string => $a->value, Action::cases());

        self::assertEqualsCanonicalizing($declared, $covered);
    }

    public function testNotOwnedProjectIsNotFoundWhateverTheActionSoItsExistenceIsNotRevealed(): void
    {
        foreach (Action::cases() as $action) {
            $decision = (new AccessPolicy())->decide($this->actor('other manager'), $action, self::OWNER);

            self::assertSame(Decision::NotFound, $decision, $action->value);
        }
    }

    public function testManagerWithoutCollaboratorIdOwnsNothing(): void
    {
        $actor = new Actor('U99', Role::ChefDeProjet, null);

        self::assertSame(Decision::NotFound, (new AccessPolicy())->decide($actor, Action::ProjectView, self::OWNER));
        self::assertSame([], (new AccessPolicy())->visibleOwners($actor));
    }

    public function testProjectWithoutOwnerIsInvisibleToManagers(): void
    {
        $manager = $this->actor('owner');

        self::assertSame(Decision::NotFound, (new AccessPolicy())->decide($manager, Action::ProjectView, ''));
    }

    public function testVisibleOwnersAreOnlyTheManagersOwnForManagersEverythingForDirectorNothingForAnonymous(): void
    {
        $policy = new AccessPolicy();

        self::assertSame([self::OWNER], $policy->visibleOwners($this->actor('owner')));
        self::assertNull($policy->visibleOwners($this->actor('director')));
        self::assertSame([], $policy->visibleOwners(null));
    }

    private function actor(string $who): ?Actor
    {
        return match ($who) {
            'anonymous' => null,
            'owner' => new Actor('U01', Role::ChefDeProjet, self::OWNER),
            'other manager' => new Actor('U02', Role::ChefDeProjet, 'C02'),
            'director' => new Actor('U09', Role::Directeur, null),
            default => throw new \InvalidArgumentException($who),
        };
    }
}
