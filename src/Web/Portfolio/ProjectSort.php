<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** The sorts of the list of projects. The value is what travels in the `tri` query parameter, on the screen and in the API. */
enum ProjectSort: string
{
    case Drift = 'derive';
    case NextMilestone = 'jalon';

    /** @throws \InvalidArgumentException when the parameter names no sort: a typo must not silently give another order */
    public static function fromQuery(?string $value): self
    {
        if (null === $value || '' === $value) {
            return self::Drift;
        }

        return self::tryFrom($value) ?? throw new \InvalidArgumentException(sprintf('Tri inconnu « %s » : « derive » ou « jalon » sont attendus.', $value));
    }

    public function label(): string
    {
        return match ($this) {
            self::Drift => 'dérive décroissante',
            self::NextMilestone => 'prochain jalon',
        };
    }
}
