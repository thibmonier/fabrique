<?php

declare(strict_types=1);

namespace App\Integration\Import;

/** What the screen and the API hand to the import: the file, its type, who sends it and when. */
final readonly class ImportSubmission
{
    public function __construct(
        public string $type,
        public string $path,
        public string $fileName,
        public string $authorId,
        public \DateTimeImmutable $submittedAt,
    ) {}
}
