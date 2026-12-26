<?php

declare(strict_types=1);

namespace App\Web\Component;

use App\Pilotage\Ratio;
use App\Projet\RemainingWork\InvalidRemainingWork;
use App\Projet\RemainingWork\RemainingWorkConflict;
use App\Web\Portfolio\ConsumptionChart;
use App\Web\Portfolio\ConsumptionChartBuilder;
use App\Web\Portfolio\NumberFormat;
use App\Web\Portfolio\ProjectSheet;
use App\Web\Portfolio\ProjectSheetService;
use App\Web\Portfolio\RemainingWorkLot;
use App\Web\Portfolio\StaffingChart;
use App\Web\Portfolio\StaffingChartBuilder;
use App\Web\Portfolio\RemainingWorkService;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PreReRender;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * The project sheet as a Live Component (ADR-02, US-011): saving remaining work re-renders the
 * status, the figures and the history in place. It holds no rule: rights, validation, the write and
 * every figure come from the services the API calls too, so the screen and the API cannot diverge.
 *
 * The sheet is recalculated at every render, through the services that check the rights: a refresh
 * of the component cannot show more than the page itself.
 */
#[AsLiveComponent]
final class ProjectSheetLive
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $projectId = '';

    #[LiveProp(writable: true, onUpdated: 'lotChosen')]
    public string $lot = '';

    #[LiveProp(writable: true)]
    public string $days = '';

    /**
     * What the chosen lot held for today when it was chosen: handed back with the entry, so that an
     * entry made in the meantime by someone else is a conflict, not an overwrite (TASK-082).
     */
    #[LiveProp]
    public ?string $expected = null;

    #[LiveProp]
    public ?string $error = null;

    /** The input the error belongs to ("lot" or "jours"), so the message is tied to its field. */
    #[LiveProp]
    public ?string $errorField = null;

    #[LiveProp]
    public ?string $saved = null;

    public ProjectSheet $sheet;

    /** Null when no week is consumed: the sheet then says what will make the chart appear. */
    public ?ConsumptionChart $consumptionChart = null;

    /** Null when the project has no need and no assignment on the eight weeks. */
    public ?StaffingChart $staffingChart = null;

    /** @var list<RemainingWorkLot> */
    public array $history = [];

    public function __construct(
        private readonly ProjectSheetService $sheets,
        private readonly RemainingWorkService $remainingWork,
        private readonly ConsumptionChartBuilder $consumption,
        private readonly StaffingChartBuilder $staffing,
    ) {}

    /**
     * Loaded before each render rather than from the template: Twig wraps what a template throws,
     * and a refusal of the access gate must reach the listener that turns it into a 404 as it is.
     */
    #[PostMount]
    #[PreReRender]
    public function load(): void
    {
        $this->sheet = $this->sheets->forProject($this->projectId);
        $this->history = $this->remainingWork->history($this->projectId);
        $this->consumptionChart = $this->consumption->forProject($this->sheet->project);
        $this->staffingChart = $this->staffing->forProject($this->projectId);
    }

    public function getExpectedLabel(): string
    {
        return null === $this->expected ? '' : NumberFormat::days(Ratio::fromDecimal($this->expected));
    }

    public function lotChosen(): void
    {
        $this->lot = trim($this->lot);
        $this->expected = '' === $this->lot ? null : $this->remainingWork->daysToday($this->projectId, $this->lot);
        $this->error = $this->errorField = $this->saved = null;
    }

    #[LiveAction]
    public function save(): void
    {
        $this->error = $this->errorField = $this->saved = null;
        try {
            $receipt = $this->remainingWork->record($this->projectId, $this->lot, $this->days, $this->expected);
        } catch (InvalidRemainingWork $invalid) {
            $this->error = $invalid->getMessage();
            $this->errorField = 'lot' === $invalid->field ? 'lot' : 'jours';

            return;
        } catch (RemainingWorkConflict $conflict) {
            // The user sees what is stored now; saving again overwrites it knowingly, never silently.
            $this->error = $conflict->getMessage();
            $this->errorField = 'jours';
            $this->expected = $conflict->currentDays;

            return;
        }
        $this->expected = $receipt->entry->days;
        $this->saved = $receipt->entry->lot;
        $this->days = '';
    }
}
