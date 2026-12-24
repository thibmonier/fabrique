<?php

declare(strict_types=1);

namespace App\Integration\ApiResource;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Integration\Import\InvalidImportFile;
use App\Integration\Import\InvalidUpload;
use App\Integration\Import\UploadHandler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** @implements ProcessorInterface<mixed, ImportResource> */
final readonly class ImportProcessor implements ProcessorInterface
{
    public function __construct(private UploadHandler $uploads) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ImportResource
    {
        $request = $context['request'] ?? null;
        if (!$request instanceof Request) {
            throw ProblemException::badRequest('Requête illisible : un envoi multipart est attendu.');
        }

        $file = $request->files->get('fichier');
        $type = $request->request->get('type');

        try {
            return ImportResource::fromImport($this->uploads->handle(
                $file instanceof UploadedFile ? $file : null,
                is_string($type) ? $type : null,
                new \DateTimeImmutable(),
            ));
        } catch (InvalidUpload $invalid) {
            throw new ValidationProblem('Requête invalide.', $invalid->violations);
        } catch (InvalidImportFile $refused) {
            throw new ValidationProblem($refused->getMessage(), [$refused->field => $refused->getMessage()]);
        }
    }
}
