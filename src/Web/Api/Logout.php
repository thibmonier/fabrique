<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;

/** POST /api/logout: ends the session on the server side (api.md, "Authentification"). */
#[ApiResource(
    shortName: 'Logout',
    operations: [
        new Post(
            uriTemplate: '/logout',
            status: 204,
            description: 'Ferme la session : elle est invalidée côté serveur.',
            input: false,
            output: false,
            read: false,
            deserialize: false,
            processor: LogoutProcessor::class,
        ),
    ],
)]
final class Logout {}
