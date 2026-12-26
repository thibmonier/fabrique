<?php

declare(strict_types=1);

namespace App\Web\Api\Contract;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\Model\MediaType;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use ApiPlatform\OpenApi\Model\SecurityScheme;
use ApiPlatform\OpenApi\OpenApi;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

/**
 * FR-029, DoD: the contract says, for each operation, who may call it, what it answers with an
 * example, and which errors it can answer, in RFC 9457. The facts live in OperationCatalog,
 * ErrorCatalog and SchemaCatalog; this class only applies them. A response a resource already
 * described with an example (the imports) is kept as it is.
 */
#[AsDecorator('api_platform.openapi.factory')]
final readonly class ContractOpenApi implements OpenApiFactoryInterface
{
    private const string EXAMPLES = __DIR__ . '/exemples';

    public function __construct(private OpenApiFactoryInterface $decorated) {}

    /** @param array<string, mixed> $context */
    public function __invoke(array $context = []): OpenApi
    {
        $openApi = ($this->decorated)($context);
        $paths = $openApi->getPaths();
        foreach (OperationCatalog::all() as $contract) {
            $item = $paths->getPath($contract->path);
            $operation = null === $item ? null : self::operationOf($item, $contract->method);
            if (null !== $item && null !== $operation) {
                $documented = $this->document($operation, $contract);
                $paths->addPath($contract->path, match ($contract->method) {
                    'post' => $item->withPost($documented),
                    'put' => $item->withPut($documented),
                    default => $item->withGet($documented),
                });
            }
        }

        return $this->withComponents($openApi->withPaths($paths));
    }

    private static function operationOf(PathItem $item, string $method): ?Operation
    {
        return match ($method) {
            'post' => $item->getPost(),
            'put' => $item->getPut(),
            default => $item->getGet(),
        };
    }

    private function document(Operation $operation, OperationContract $contract): Operation
    {
        $description = ($contract->description ?? $operation->getDescription() ?? '') . "\n\n" . $contract->access->sentence();
        $operation = $operation->withSummary($contract->summary ?? $operation->getSummary() ?? '')->withDescription(trim($description))
            ->withSecurity(Access::Public === $contract->access ? [] : [['session' => []]])
            ->withResponses($this->responses($operation, $contract))
            ->withParameters($this->parameters($operation, $contract));

        return null === $contract->request ? $operation : $operation->withRequestBody($this->requestBody($operation, $contract->request));
    }

    /** @return list<Parameter> */
    private function parameters(Operation $operation, OperationContract $contract): array
    {
        return array_values(array_map(
            static fn(Parameter $p): Parameter => 'path' === $p->getIn() && null !== ($description = 'lot' === $p->getName() ? $contract->lotDescription : $contract->idDescription) ? $p->withDescription($description) : $p,
            $operation->getParameters() ?? [],
        ));
    }

    /** @return array<int|string, Response> */
    private function responses(Operation $operation, OperationContract $contract): array
    {
        $existing = $operation->getResponses() ?? [];
        $responses = [];
        foreach ($existing as $status => $response) {
            if ($response instanceof Response && (int) $status < 400) {
                $responses[(string) $status] = null === $contract->example || 200 !== (int) $status ? $response : $this->withExample($response, $contract->example);
            }
        }
        foreach ($contract->errors as $status => $title) {
            $documented = $existing[(string) $status] ?? null;
            $responses[(string) $status] = $documented instanceof Response && $this->hasExample($documented) ? $documented : ErrorCatalog::response($status, $title);
        }
        ksort($responses);

        return $responses;
    }

    private function hasExample(Response $response): bool
    {
        foreach ($response->getContent() ?? [] as $media) {
            if (null !== ($media instanceof MediaType ? $media->getExample() : (is_array($media) ? ($media['example'] ?? null) : null))) {
                return true;
            }
        }

        return false;
    }

    private function withExample(Response $response, string $file): Response
    {
        $content = $response->getContent() ?? new \ArrayObject();
        $content['application/json'] = $this->withMediaExample($content['application/json'] ?? null, json_decode((string) file_get_contents(self::EXAMPLES . "/$file.json"), true, 512, JSON_THROW_ON_ERROR));

        return $response->withContent($content);
    }

    /** @return MediaType|array<mixed> */
    private function withMediaExample(mixed $media, mixed $example): MediaType|array
    {
        return match (true) {
            $media instanceof MediaType => $media->withExample($example),
            is_array($media) => ['example' => $example] + $media,
            default => ['example' => $example],
        };
    }

    /** @param array<string, mixed> $example */
    private function requestBody(Operation $operation, array $example): RequestBody
    {
        $body = $operation->getRequestBody() ?? new RequestBody();
        $content = $body->getContent() ?? new \ArrayObject();
        $content['application/json'] = $this->withMediaExample($content['application/json'] ?? null, $example);

        return $body->withContent($content);
    }

    private function withComponents(OpenApi $openApi): OpenApi
    {
        $components = $openApi->getComponents();
        $schemas = $components->getSchemas() ?? new \ArrayObject();
        foreach (SchemaCatalog::components() as $name => $schema) {
            $schemas[$name] = $schema;
        }
        foreach (SchemaCatalog::properties() as $name => $properties) {
            $current = (array) ($schemas[$name] ?? []);
            $current['properties'] = $properties + (array) ($current['properties'] ?? []);
            $schemas[$name] = $current;
        }
        $schemes = new \ArrayObject(['session' => new SecurityScheme('apiKey', 'Session ouverte par `POST /api/login`. Le cookie est HttpOnly et SameSite=Lax.', 'PHPSESSID', 'cookie')]);

        return $openApi->withComponents($components->withSchemas($schemas)->withSecuritySchemes($schemes));
    }
}
