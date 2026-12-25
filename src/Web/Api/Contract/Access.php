<?php

declare(strict_types=1);

namespace App\Web\Api\Contract;

/** Who may call an operation: the sentence is the one the contract shows to its readers. */
enum Access
{
    case Public;
    case Session;
    case Director;

    public function sentence(): string
    {
        return match ($this) {
            self::Public => 'Authentification : aucune, c\'est cette opération qui ouvre la session.',
            self::Session => 'Authentification : session ouverte par `POST /api/login` (cookie `PHPSESSID`). Sans session : 401.',
            self::Director => 'Authentification : session du directeur, ouverte par `POST /api/login` (cookie `PHPSESSID`). Sans session : 401 ; pour un chef de projet : 403.',
        };
    }
}
