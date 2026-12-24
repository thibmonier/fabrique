<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Entity\Import;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** The one path from an uploaded file to an import: the screen and the API both go through it (FR-027). */
final readonly class UploadHandler
{
    private const int MAX_BYTES = 5_000_000;

    public function __construct(private ImportService $imports, private CurrentAuthor $author) {}

    /**
     * @throws InvalidUpload when the request is incomplete or the upload failed
     * @throws InvalidImportFile when the file as a whole cannot be imported
     */
    public function handle(?UploadedFile $file, ?string $type, \DateTimeImmutable $now): Import
    {
        $violations = $this->violations($file, $type);
        if ($violations !== [] || $file === null || $type === null) {
            throw new InvalidUpload($violations);
        }

        return $this->imports->import(new ImportSubmission($type, $file->getPathname(), $file->getClientOriginalName(), $this->author->id(), $now));
    }

    /** @return array<string, string> */
    private function violations(?UploadedFile $file, ?string $type): array
    {
        $violations = [];
        if ($type === null || trim($type) === '') {
            $violations['type'] = 'Le type de fichier est obligatoire.';
        }
        if ($file === null) {
            $violations['fichier'] = 'Le fichier est obligatoire.';
        } elseif (!$file->isValid()) {
            $violations['fichier'] = 'Le fichier n\'a pas pu être reçu (trop volumineux ou transfert interrompu).';
        } elseif ($file->getSize() > self::MAX_BYTES) {
            $violations['fichier'] = 'Le fichier dépasse 5 Mo.';
        }

        return $violations;
    }
}
