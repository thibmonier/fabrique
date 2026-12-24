<?php

declare(strict_types=1);

namespace App\Integration\Import;

/**
 * Who sends an import.
 *
 * shortcut: no authentication exists yet (US-008), so every import is attributed to the same
 * placeholder and the screen and the API are open. Replace the body by the logged-in user's id
 * and protect both entry points with the administrator right when US-008 lands.
 */
final readonly class CurrentAuthor
{
    public function id(): string
    {
        return 'U00';
    }
}
