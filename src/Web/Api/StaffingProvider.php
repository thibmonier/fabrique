<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Pilotage\ProfileCoverage;
use App\Pilotage\Ratio;
use App\Web\Portfolio\ProjectStaffing;
use App\Web\Portfolio\StaffingCell;
use App\Web\Portfolio\StaffingPerson;
use App\Web\Portfolio\StaffingService;
use App\Web\Portfolio\StaffingWeek;

/**
 * Reads the staffing of one project from the service the screen uses, and writes it as the API
 * says it. Figures are the view's; nothing is calculated here.
 *
 * @implements ProviderInterface<StaffingResource>
 */
final readonly class StaffingProvider implements ProviderInterface
{
    public function __construct(private StaffingService $staffing) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): StaffingResource
    {
        $id = $uriVariables['id'] ?? null;
        $project = ($this->staffing->project(is_string($id) ? $id : throw new \InvalidArgumentException('Identifiant de projet attendu.')))->projects[0];

        return new StaffingResource($project->id, $project->name, array_map($this->week(...), $project->weeks), array_map($this->person(...), $project->people), $project->isEmpty());
    }

    /** @return array{semaine_du: string, ferme: float, provisoire: float, besoin: float, non_couvert: float, par_profil: list<array{profil: string, besoin: float, affecte: float, non_couvert: float}>} */
    private function week(StaffingWeek $week): array
    {
        return [
            'semaine_du' => $week->week->format('Y-m-d'),
            'ferme' => self::days($week->firm),
            'provisoire' => self::days($week->provisional),
            'besoin' => self::days($week->needed),
            'non_couvert' => self::days($week->uncovered),
            'par_profil' => array_map(static fn(ProfileCoverage $c): array => ['profil' => $c->profile, 'besoin' => self::days($c->needed), 'affecte' => self::days($c->assigned), 'non_couvert' => self::days($c->uncovered())], $week->coverage),
        ];
    }

    /** @return array{collaborateur_id: string, nom: string, profil: string, semaines: list<array{semaine_du: string, ferme: float, provisoire: float, absence: float}>} */
    private function person(StaffingPerson $person): array
    {
        return [
            'collaborateur_id' => $person->id,
            'nom' => $person->name,
            'profil' => $person->profile,
            'semaines' => array_map(static fn(StaffingCell $c): array => ['semaine_du' => $c->week->format('Y-m-d'), 'ferme' => self::days($c->firm), 'provisoire' => self::days($c->provisional), 'absence' => self::days($c->absence)], $person->cells),
        ];
    }

    private static function days(Ratio $days): float
    {
        return (float) $days->toDecimal(2);
    }
}
