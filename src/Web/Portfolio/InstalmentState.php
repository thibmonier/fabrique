<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** The three states of an instalment as stored in `echeances.etat`, and how the schedule words them (PRJ-05). */
enum InstalmentState: string
{
    case ToInvoice = 'à facturer';
    case Invoiced = 'facturé';
    case Collected = 'encaissé';

    public function word(): string
    {
        return match ($this) {
            self::ToInvoice => 'À facturer',
            self::Invoiced => 'Facturée',
            self::Collected => 'Encaissée',
        };
    }
}
