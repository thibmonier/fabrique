<?php

declare(strict_types=1);

namespace App\Integration\ApiResource;

use ApiPlatform\Metadata\Exception\HttpExceptionInterface;
use ApiPlatform\Metadata\Exception\ProblemExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface as SymfonyHttpExceptionInterface;

/**
 * An error rendered as RFC 9457 `application/problem+json` with the `type` of architecture/api.md
 * and a French message that can be shown on screen (NFR-025).
 */
final class ProblemException extends \RuntimeException implements ProblemExceptionInterface, HttpExceptionInterface, SymfonyHttpExceptionInterface
{
    private function __construct(
        private readonly int $status,
        private readonly string $type,
        private readonly string $title,
        string $detail,
    ) {
        parent::__construct($detail);
    }

    public static function notFound(string $detail): self
    {
        return new self(404, '/erreurs/introuvable', 'Introuvable', $detail);
    }

    public static function conflict(string $detail): self
    {
        return new self(409, '/erreurs/conflit', 'Conflit de saisie', $detail);
    }

    public static function badRequest(string $detail): self
    {
        return new self(400, '/erreurs/requete-invalide', 'Requête invalide', $detail);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getDetail(): string
    {
        return $this->getMessage();
    }

    public function getInstance(): ?string
    {
        return null;
    }

    public function getStatusCode(): int
    {
        return $this->status;
    }

    /** @return array<string, string> */
    public function getHeaders(): array
    {
        return [];
    }
}
