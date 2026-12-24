<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Bundle\SecurityBundle\Security;

/** @implements ProcessorInterface<mixed, null> */
final readonly class LogoutProcessor implements ProcessorInterface
{
    public function __construct(private Security $security) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        // No CSRF token: the API relies on SameSite=Lax and on the JSON content type.
        $this->security->logout(false);

        return null;
    }
}
