<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Computed;
use App\Pilotage\CriterionKey;
use App\Pilotage\Indicator;
use App\Pilotage\Ratio;

/** French wording and formatting of the list. It chooses words; every figure and the status come from Pilotage. */
final readonly class ProjectListPresenter
{
    private const NOT_COMPUTABLE = 'non calculable';

    public function __construct(private StatusPresenter $statuses = new StatusPresenter()) {}

    public function line(ProjectListRow $row): ProjectListLine
    {
        $project = $row->project;
        $indicators = $row->health->indicators;
        $drift = $indicators->drift;

        return new ProjectListLine(
            $project->id,
            $project->nom,
            $project->client,
            $row->health->status->status,
            $this->statuses->present($row->health)->word,
            NumberFormat::days($indicators->consumedDays) . ' / ' . $this->days($indicators->sold) . ' j',
            $this->days($indicators->landing) . ' j',
            $drift instanceof Computed ? NumberFormat::signedPercent($drift->value->percent()) : self::NOT_COMPUTABLE,
            $row->health->status->result(CriterionKey::Drift)->status,
            $drift->reason()?->request(),
            $this->margin($indicators->soldMargin),
            $indicators->soldMargin instanceof Computed && $indicators->soldMargin->value->compareTo(Ratio::fromInt(0)) < 0,
            $project->prochainJalon,
            new \DateTimeImmutable($project->dateJalon),
        );
    }

    private function days(Indicator $days): string
    {
        return $days instanceof Computed ? NumberFormat::days($days->value) : '—';
    }

    private function margin(Indicator $margin): string
    {
        return $margin instanceof Computed ? NumberFormat::percent($margin->value->percent()) : self::NOT_COMPUTABLE;
    }
}
