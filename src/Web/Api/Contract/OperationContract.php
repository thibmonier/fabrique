<?php

declare(strict_types=1);

namespace App\Web\Api\Contract;

/**
 * What the contract says of one operation beyond what its resource declares: who may call it, which
 * errors it answers and an example of its answer (FR-029, DoD: "décrite dans OpenAPI avec ses erreurs").
 */
final readonly class OperationContract
{
    /**
     * @param array<int, ?string> $errors   status => title when it differs from the catalogue's
     * @param ?string             $example  file of exemples/ holding the answer of the success status
     * @param ?array<string, mixed> $request example of the request body
     * @param ?string $idDescription what the `{id}` of the path designates
     * @param ?string $lotDescription what the `{lot}` of the path designates
     */
    public function __construct(
        public string $method,
        public string $path,
        public Access $access,
        public array $errors,
        public ?string $summary = null,
        public ?string $description = null,
        public ?string $example = null,
        public ?array $request = null,
        public ?string $idDescription = null,
        public ?string $lotDescription = null,
    ) {}
}
