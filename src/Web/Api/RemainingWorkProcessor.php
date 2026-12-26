<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Integration\ApiResource\ProblemException;
use App\Integration\ApiResource\ValidationProblem;
use App\Projet\RemainingWork\InvalidRemainingWork;
use App\Projet\RemainingWork\RemainingWorkConflict;
use App\Web\Portfolio\RemainingWorkService;
use Symfony\Component\HttpFoundation\Request;

/** @implements ProcessorInterface<mixed, RemainingWorkResource> */
final readonly class RemainingWorkProcessor implements ProcessorInterface
{
    public function __construct(private RemainingWorkService $service, private StatusPayload $statusPayload) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): RemainingWorkResource
    {
        $request = $context['request'] ?? null;
        $body = $request instanceof Request ? $this->body($request) : throw ProblemException::badRequest('Requête illisible : un corps JSON {"jours"} est attendu.');
        $id = $uriVariables['id'] ?? null;
        $lot = $uriVariables['lot'] ?? null;
        if (!is_string($id) || !is_string($lot)) {
            throw ProblemException::badRequest('Projet et lot attendus dans le chemin.');
        }

        try {
            $receipt = $this->service->record($id, $lot, $this->text($body, 'jours'), $this->optionalText($body, 'valeur_precedente'));
        } catch (InvalidRemainingWork $invalid) {
            throw new ValidationProblem('Données refusées.', [$invalid->field => $invalid->getMessage()]);
        } catch (RemainingWorkConflict $conflict) {
            throw ProblemException::conflict($conflict->getMessage());
        }

        return new RemainingWorkResource(
            $id,
            $receipt->entry->lot,
            $receipt->entry->on->format('Y-m-d'),
            (float) $receipt->entry->days,
            $receipt->entry->authorId,
            IndicatorsPayload::from($receipt->health->indicators) + ['statut_calcule' => $this->statusPayload->from($receipt->health)],
        );
    }

    /** @return array<mixed> */
    private function body(Request $request): array
    {
        $body = json_decode($request->getContent(), true);

        return is_array($body) ? $body : throw ProblemException::badRequest('Requête illisible : un corps JSON {"jours"} est attendu.');
    }

    /** @param array<mixed> $body */
    private function text(array $body, string $key): string
    {
        return $this->optionalText($body, $key) ?? '';
    }

    /**
     * A JSON number or string, as text, so that the one parser of the domain judges it (a float with
     * more than two decimals is refused there); anything else (an array, a boolean) reads as unreadable, never as zero.
     *
     * @param array<mixed> $body
     */
    private function optionalText(array $body, string $key): ?string
    {
        $value = $body[$key] ?? null;

        return match (true) {
            null === $value => null,
            is_string($value), is_int($value), is_float($value) => (string) $value,
            default => throw new ValidationProblem('Données refusées.', [$key => 'Saisissez un nombre de jours, par exemple 42,5.']),
        };
    }
}
