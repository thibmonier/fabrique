<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Pilotage\Ratio;
use App\Web\Portfolio\HomeAlert;
use App\Web\Portfolio\HomeAlertsService;
use App\Web\Portfolio\HomeFiguresService;
use App\Web\Portfolio\SheetFigure;
use App\Web\Portfolio\WeeklyTodoItem;
use App\Web\Portfolio\WeeklyTodoService;

/**
 * Writes the home page as the API says it. Everything comes from the three services the screen
 * calls; nothing is calculated here.
 *
 * @implements ProviderInterface<HomeResource>
 */
final readonly class HomeProvider implements ProviderInterface
{
    public function __construct(private HomeAlertsService $alerts, private WeeklyTodoService $todo, private HomeFiguresService $figures) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): HomeResource
    {
        $alerts = $this->alerts->current();

        return new HomeResource(
            'chef-de-projet',
            $alerts->headline(),
            $alerts->on->format('Y-m-d'),
            $alerts->projectCount,
            ['total' => $alerts->total(), 'masquees' => $alerts->hidden, 'liste' => '/projets', 'membres' => array_map($this->alert(...), $alerts->shown)],
            array_map($this->todoItem(...), $this->todo->current()),
            array_map($this->figure(...), $this->figures->current()->figures ?? []),
        );
    }

    /** @return array<string, mixed> */
    private function alert(HomeAlert $alert): array
    {
        return [
            'projet_id' => $alert->projectId,
            'projet' => $alert->projectName,
            'gravite' => $alert->status->value,
            'libelle' => $alert->word,
            'critere' => $alert->criterion?->value,
            'regle' => $alert->rule,
            'constat' => $alert->finding,
            'valeur' => self::number($alert->value),
            'seuil' => self::number($alert->limit),
            'unite' => $alert->criterion?->unit(),
            'seuil_texte' => $alert->thresholdLine,
            'depuis' => $alert->since->format('Y-m-d'),
            'action' => ['libelle' => $alert->actionLabel, 'chemin' => $alert->actionPath],
        ];
    }

    /** @return array<string, mixed> */
    private function todoItem(WeeklyTodoItem $item): array
    {
        return [
            'projet_id' => $item->projectId,
            'projet' => $item->projectName,
            'titre' => $item->title,
            'detail' => $item->detail,
            'echeance' => $item->dueOn?->format('Y-m-d'),
            'action' => ['libelle' => $item->actionLabel, 'chemin' => $item->actionPath],
        ];
    }

    /** @return array{cle: string, libelle: string, valeur: ?string, sous_ligne: string} */
    private function figure(SheetFigure $figure): array
    {
        return ['cle' => $figure->key, 'libelle' => $figure->label, 'valeur' => $figure->value, 'sous_ligne' => $figure->hint];
    }

    private static function number(?Ratio $ratio): ?float
    {
        return null === $ratio ? null : (float) $ratio->toDecimal(2);
    }
}
