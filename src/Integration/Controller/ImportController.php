<?php

declare(strict_types=1);

namespace App\Integration\Controller;

use App\Integration\Entity\Import;
use App\Integration\Import\ImporterRegistry;
use App\Integration\Import\ImportHistory;
use App\Integration\Import\InvalidImportFile;
use App\Integration\Import\InvalidUpload;
use App\Integration\Import\UploadHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * FR-024, FR-026: the import screen. It calls the same UploadHandler as POST /api/imports
 * and reads the same Import entity as GET /api/imports/{id} (FR-027).
 */
final class ImportController extends AbstractController
{
    private const array TYPE_LABELS = ['collaborateurs' => 'Collaborateurs', 'projets' => 'Projets', 'temps' => 'Temps'];

    public function __construct(
        private readonly UploadHandler $uploads,
        private readonly ImportHistory $history,
        private readonly ImporterRegistry $importers,
    ) {}

    #[Route('/imports', name: 'integration_imports', methods: ['GET'])]
    public function form(Request $request): Response
    {
        return $this->renderForm($request, [], null);
    }

    #[Route('/imports', name: 'integration_imports_submit', methods: ['POST'])]
    public function submit(Request $request): Response
    {
        $file = $request->files->get('fichier');
        $type = $request->request->get('type');
        $type = is_string($type) ? $type : null;

        try {
            $import = $this->uploads->handle($file instanceof UploadedFile ? $file : null, $type, new \DateTimeImmutable());
        } catch (InvalidUpload $invalid) {
            return $this->renderForm($request, $invalid->violations, $type);
        } catch (InvalidImportFile $refused) {
            return $this->renderForm($request, [$refused->field => $refused->getMessage()], $type);
        }

        return $this->redirectToRoute('integration_import', ['reference' => $import->reference(), 'theme' => $request->query->get('theme')], Response::HTTP_SEE_OTHER);
    }

    #[Route('/imports/{reference}', name: 'integration_import', requirements: ['reference' => 'IMP-\d+'], methods: ['GET'])]
    public function report(Request $request, string $reference): Response
    {
        $import = $this->history->find((int) substr($reference, 4));
        if ($import === null) {
            throw $this->createNotFoundException(sprintf('Import introuvable : %s.', $reference));
        }

        return $this->render('integration/report.html.twig', [
            'theme' => $this->theme($request),
            'import' => $import,
            'imported_at' => $this->label($import),
            'type_label' => self::TYPE_LABELS[$import->type] ?? $import->type,
        ]);
    }

    /** @param array<string, string> $violations */
    private function renderForm(Request $request, array $violations, ?string $selectedType): Response
    {
        return $this->render('integration/form.html.twig', [
            'theme' => $this->theme($request),
            'types' => array_intersect_key(self::TYPE_LABELS, array_flip($this->importers->types())),
            'selected_type' => $selectedType,
            'violations' => $violations,
            'recent' => array_map(fn(Import $import): array => ['import' => $import, 'label' => $this->label($import)], $this->history->latest(10)),
        ], new Response(status: $violations === [] ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    private function theme(Request $request): string
    {
        return $request->query->get('theme') === 'sombre' ? 'dark' : 'light';
    }

    private function label(Import $import): string
    {
        $formatter = new \IntlDateFormatter('fr_FR', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, 'Europe/Paris', null, "d MMMM y 'à' HH:mm");

        return (string) $formatter->format($import->importedAt);
    }
}
