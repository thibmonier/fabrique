<?php

declare(strict_types=1);

namespace App\Integration\Dataset;

/**
 * Tables of the fictional dataset: one CSV file each, same name as the table.
 * Columns listed are the CSV headers; those in BOOLEAN_COLUMNS hold "oui"/"non".
 */
final class DatasetTables
{
    public const array BOOLEAN_COLUMNS = ['facturable', 'valide'];

    public const array TABLES = [
        'collaborateurs',
        'couts_profils',
        'projets',
        'temps',
        'reste_a_faire',
        'affectations',
        'besoins',
        'absences',
        'echeances',
        'points_hebdomadaires',
        'arbitrages',
        'notes',
        'ca_mensuel',
    ];
}
