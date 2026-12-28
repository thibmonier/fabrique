<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * Sold margin minus margin at completion (docs/02, "Écart de marge et part facturée"), for one
 * project or for the total margins of a set. A fraction of the contract, unrounded, positive when
 * margin was lost. With a margin missing, its reason travels instead of a zero.
 */
final class MarginGap
{
    public static function between(Indicator $soldMargin, Indicator $completionMargin): Indicator
    {
        // With both margins missing, the reason of the completion margin is the one shown.
        if (!$completionMargin instanceof Computed) {
            return $completionMargin;
        }

        return $soldMargin instanceof Computed ? new Computed($soldMargin->value->sub($completionMargin->value)) : $soldMargin;
    }
}
