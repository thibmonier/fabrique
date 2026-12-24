<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * The firewall answers every well-formed POST /api/login before routing. Reaching this processor
 * means the request was not JSON or lacked its fields: a malformed request, never a login.
 *
 * @implements ProcessorInterface<LoginCredentials, never>
 */
final class LoginFallbackProcessor implements ProcessorInterface
{
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): never
    {
        throw new BadRequestHttpException('Requête invalide : un corps JSON {"email", "password"} est attendu.');
    }
}
