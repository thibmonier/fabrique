<?php

declare(strict_types=1);

namespace App\Web\Api;

/** Body of POST /api/login. The firewall reads it; this class only describes it in the contract. */
final class LoginCredentials
{
    public function __construct(
        public string $email = '',
        public string $password = '',
    ) {}
}
