<?php

declare(strict_types=1);

namespace App\Acces\Domain;

/** Security events recorded in the journal (OWASP A09). */
enum AccessEvent: string
{
    case LoginSuccess = 'connexion';
    case LoginFailure = 'echec_connexion';
    case LoginThrottled = 'connexion_limitee';
    case Logout = 'deconnexion';
    case SessionExpired = 'session_expiree';
    case AccessRefused = 'acces_refuse';
}
