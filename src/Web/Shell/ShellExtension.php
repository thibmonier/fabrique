<?php

declare(strict_types=1);

namespace App\Web\Shell;

use App\Integration\Import\ImportHistory;
use App\Shared\ReferenceDate;
use App\Web\Http\CspNonce;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFilter;

/** What the shared chrome of docs/04 needs on every screen: the reference date and a person's initials. */
final class ShellExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly ReferenceDate $referenceDate,
        private readonly RequestStack $requests,
        private readonly ImportHistory $imports,
    ) {}

    /** @return array<string, mixed> */
    public function getGlobals(): array
    {
        return [
            'reference_date' => $this->referenceDate->value,
            'data_origin' => $this->dataOrigin(),
            'csp_nonce' => CspNonce::of($this->requests->getCurrentRequest() ?? new Request()),
        ];
    }

    /**
     * What the mockups validated on 2026-12-24 write in the top bar, and what INT-02 asks for: the
     * last import, not the reference date. The two are different facts, and showing the second under
     * the first one's name told the reader the figures were fresher than they are.
     */
    private function dataOrigin(): string
    {
        $last = $this->imports->latest(1)[0] ?? null;

        return $last === null
            ? 'aucun import'
            : 'import du ' . $last->importedAt->format('d/m') . ' à ' . $last->importedAt->format('H:i');
    }

    /** @return list<TwigFilter> */
    public function getFilters(): array
    {
        return [new TwigFilter('initials', $this->initials(...))];
    }

    /**
     * The first letter of the first and last words that start with one, as the mockup's avatar shows
     * them. "Direction (compte fictif)" gives DF, not D(, because punctuation is not an initial.
     */
    public function initials(string $name): string
    {
        $letters = [];
        foreach (preg_split('/\s+/u', $name) ?: [] as $word) {
            if (1 === preg_match('/\p{L}/u', $word, $match)) {
                $letters[] = $match[0];
            }
        }

        if ([] === $letters) {
            return '?';
        }

        return mb_strtoupper($letters[0] . (1 === \count($letters) ? '' : $letters[\count($letters) - 1]));
    }
}
