<?php

declare(strict_types=1);

namespace App\Integration\ApiResource;

use ApiPlatform\JsonSchema\SchemaFactory;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Error as ErrorOperation;
use ApiPlatform\Metadata\ErrorResource;
use ApiPlatform\Validator\Exception\ValidationException;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

/**
 * 422 `/erreurs/validation` (architecture/api.md): the refusal comes with one violation per field,
 * rendered by API Platform in the `violations` member of the problem document.
 */
#[ErrorResource(
    uriTemplate: '/erreurs/validation/{id}',
    status: 422,
    uriVariables: ['id'],
    openapi: false,
    outputFormats: ['json' => ['application/problem+json']],
    provider: 'api_platform.validator.state.error_provider',
    shortName: 'ErreurValidation',
    description: 'Données refusées, avec une violation par champ.',
    operations: [
        new ErrorOperation(
            name: '_api_erreur_validation_problem',
            outputFormats: ['json' => ['application/problem+json']],
            normalizationContext: [
                SchemaFactory::OPENAPI_DEFINITION_NAME => '',
                'groups' => ['json'],
                'ignored_attributes' => ['trace', 'file', 'line', 'code', 'message', 'traceAsString', 'previous'],
                'skip_null_values' => true,
            ],
        ),
    ],
    graphQlOperations: [],
)]
final class ValidationProblem extends ValidationException
{
    /** @param array<string, string> $violations field => message */
    public function __construct(string $detail, array $violations)
    {
        $list = new ConstraintViolationList();
        foreach ($violations as $field => $message) {
            $list->add(new ConstraintViolation($message, null, [], null, $field, null));
        }
        parent::__construct($list, null, null, 'Données refusées');
        $this->setDetail($detail);
    }

    #[Groups(['jsonld', 'json', 'jsonapi'])]
    #[ApiProperty(writable: false, initializable: false)]
    public function getType(): string
    {
        return '/erreurs/validation';
    }
}
