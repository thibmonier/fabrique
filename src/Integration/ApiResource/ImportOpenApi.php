<?php

declare(strict_types=1);

namespace App\Integration\ApiResource;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\Model\Response;
use ApiPlatform\OpenApi\OpenApi;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

/**
 * FR-029: the contract spells out what the two import operations answer, errors included.
 * Written here rather than in attributes because the same problem schema serves every response.
 */
#[AsDecorator('api_platform.openapi.factory')]
final readonly class ImportOpenApi implements OpenApiFactoryInterface
{
    private const string PROBLEM = 'application/problem+json';

    public function __construct(private OpenApiFactoryInterface $decorated) {}

    /** @param array<string, mixed> $context */
    public function __invoke(array $context = []): OpenApi
    {
        $openApi = ($this->decorated)($context);
        $paths = $openApi->getPaths();

        $imports = $paths->getPath('/api/imports');
        if ($imports?->getPost() !== null) {
            $paths->addPath('/api/imports', $imports->withPost($imports->getPost()->withResponses([
                '200' => $this->ok('Compte rendu de l\'import : lignes lues, créées, mises à jour, rejetées (avec leur numéro et leur motif) et lignes absentes signalées. Le même fichier rejoué donne les mêmes comptes, avec « créées » à 0.', $this->example()),
                '400' => $this->problem('Requête illisible : un envoi multipart est attendu.', 400, '/erreurs/requete-invalide', 'Requête invalide'),
                '422' => $this->problem('Requête ou fichier refusés en bloc (fichier ou type manquant, type inconnu, colonnes manquantes, fichier vide ou trop gros). Rien n\'est enregistré. Une ligne en erreur, elle, ne provoque pas de 422 : elle figure dans `rejets`.', 422, '/erreurs/validation', 'Données refusées', true),
            ])->withDescription($this->description())));
        }

        $import = $paths->getPath('/api/imports/{id}');
        if ($import?->getGet() !== null) {
            $paths->addPath('/api/imports/{id}', $import->withGet($import->getGet()->withResponses([
                '200' => $this->ok('Compte rendu d\'un import déjà effectué (date, auteur, lignes, rejets).', $this->example()),
                '404' => $this->problem('Aucun import ne porte cet identifiant.', 404, '/erreurs/introuvable', 'Introuvable'),
            ])->withDescription('Relit le compte rendu d\'un import. L\'identifiant est celui renvoyé par `POST /api/imports`, par exemple `IMP-0042`. ' . $this->authentication())));
        }

        return $openApi->withPaths($paths);
    }

    private function description(): string
    {
        return 'Dépose un CSV au format de docs/03-donnees.md (UTF-8, séparateur « ; », décimales avec un point, dates AAAA-MM-JJ, semaine désignée par son lundi). '
            . 'Une ligne déjà connue est mise à jour, jamais dupliquée ; une ligne en erreur est rejetée et listée, les autres sont importées ; un identifiant inconnu crée une anomalie, pas un objet ; rien n\'est supprimé. '
            . $this->authentication();
    }

    private function authentication(): string
    {
        // shortcut: the connection arrives with US-008; until then the operations are open and the author is a placeholder.
        return 'Authentification : aucune pour l\'instant (connexion prévue par US-008) ; l\'auteur enregistré est « U00 ».';
    }

    /** @param array<string, mixed> $example */
    private function ok(string $description, array $example): Response
    {
        return new Response($description, new \ArrayObject(['application/json' => [
            'schema' => ['$ref' => '#/components/schemas/Import'],
            'example' => $example,
        ]]));
    }

    private function problem(string $description, int $status, string $type, string $title, bool $withViolations = false): Response
    {
        $example = ['type' => $type, 'title' => $title, 'status' => $status, 'detail' => $withViolations ? 'Colonnes manquantes : valide.' : $description];
        $properties = [
            'type' => ['type' => 'string', 'description' => 'Identifiant du type d\'erreur.'],
            'title' => ['type' => 'string'],
            'status' => ['type' => 'integer'],
            'detail' => ['type' => 'string', 'description' => 'Message en français, utilisable à l\'écran.'],
        ];
        if ($withViolations) {
            $example['violations'] = [['propertyPath' => 'fichier', 'message' => 'Colonnes manquantes : valide.']];
            $properties['violations'] = ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['propertyPath' => ['type' => 'string'], 'message' => ['type' => 'string']]]];
        }

        return new Response($description, new \ArrayObject([self::PROBLEM => [
            'schema' => ['type' => 'object', 'properties' => $properties],
            'example' => $example,
        ]]));
    }

    /** @return array<string, mixed> */
    private function example(): array
    {
        return [
            'id' => 'IMP-0042',
            'fichier' => 'temps.csv',
            'type' => 'temps',
            'importe_le' => '2026-12-24T08:05:00+00:00',
            'auteur_id' => 'U09',
            'lignes_lues' => 527,
            'lignes_creees' => 12,
            'lignes_mises_a_jour' => 509,
            'lignes_rejetees' => 6,
            'rejets' => [
                ['ligne' => 118, 'motif' => 'Colonne « semaine_du » : date invalide « 2026-13-45 » (AAAA-MM-JJ attendu).'],
                ['ligne' => 204, 'motif' => 'Projet inconnu : P099. Anomalie créée, aucun objet créé.'],
            ],
            'lignes_absentes_signalees' => [['cle' => 'T-0311', 'motif' => 'Présente au précédent import, absente de celui-ci.']],
        ];
    }
}
