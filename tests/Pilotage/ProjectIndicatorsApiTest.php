<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\Computed;
use App\Tests\Acces\AccesWebTestCase;
use App\Web\Portfolio\ProjectIndicatorsService;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-005 / PRJ-02, FR-002, API-02: GET /api/projets/{id} carries the indicators, calculated at read
 * time by the same service the screens use (ADR-03), and "not computable" crosses the API as a
 * normal 200 answer, never a 500.
 */
final class ProjectIndicatorsApiTest extends AccesWebTestCase
{
    /** @return iterable<string, array{string}> */
    public static function projects(): iterable
    {
        $oracle = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($oracle);
        self::assertIsArray($oracle['projets']);
        foreach (array_keys($oracle['projets']) as $id) {
            yield (string) $id => [(string) $id];
        }
    }

    #[DataProvider('projects')]
    public function testPrj02ApiFiguresEqualTheOracleForEveryProject(string $id): void
    {
        $expected = $this->expected($id);
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', '/api/projets/' . $id);

        self::assertResponseIsSuccessful();
        $indicators = $this->indicators();
        self::assertEqualsWithDelta($expected['consomme'], $indicators['consomme'], 0.0001);
        self::assertEqualsWithDelta($expected['reste'], $indicators['reste_a_faire'], 0.0001);
        foreach (['atterrissage' => 'atterrissage', 'derive' => 'derive_pct', 'avancement' => 'avancement_pct', 'ca_produit' => 'ca_produit', 'marge_vendue' => 'marge_vendue_pct', 'marge_terminaison' => 'marge_terminaison_pct', 'marge_perdue' => 'marge_perdue'] as $field => $key) {
            self::assertEqualsWithDelta($expected[$key], $this->figure($indicators, $field)['valeur'], 0.0001, "$field of $id");
        }
        self::assertEqualsWithDelta($expected['facture'], $indicators['facture'], 0.0001);
    }

    public function testPrj02P001ShowsA360DayLandingAndAPlus12Point5PercentDrift(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', '/api/projets/P001');

        $indicators = $this->indicators();
        self::assertSame(['calculable' => true, 'valeur' => 360.0, 'unite' => 'jours'], $this->figure($indicators, 'atterrissage'));
        self::assertSame(['calculable' => true, 'valeur' => 12.5, 'unite' => 'pourcent'], $this->figure($indicators, 'derive'));
        self::assertSame([], $indicators['demandes']);
    }

    public function testPrj02TheServiceThatFeedsTheScreensGivesTheFigureTheApiReturns(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/projets/P001');
        $fromApi = $this->figure($this->indicators(), 'atterrissage')['valeur'];

        $fromService = self::getContainer()->get(ProjectIndicatorsService::class)->forProject('P001');

        self::assertInstanceOf(Computed::class, $fromService->landing);
        self::assertSame($fromApi, (float) $fromService->landing->value->toDecimal(2));
    }

    public function testPrj02AProjectWithoutSoldDaysAnswers200WithANotComputableDriftAnAnOrangeFloorAndARequest(): void
    {
        $this->withProject('T901', null, '10', function (): void {
            $this->loginAs(self::MANAGER_C01);
            $this->client->request('GET', '/api/projets/T901');

            self::assertResponseStatusCodeSame(200);
            $indicators = $this->indicators();
            foreach (['derive', 'marge_vendue', 'marge_perdue'] as $field) {
                $figure = $this->figure($indicators, $field);
                self::assertFalse($figure['calculable'], $field);
                self::assertNull($figure['valeur'], "$field is null, never 0");
                self::assertIsString($figure['motif']);
                self::assertStringContainsString('jours vendus', $figure['motif']);
            }
            self::assertSame('orange', $indicators['statut_minimal']);
            self::assertSame(['Corriger les jours vendus du projet.'], $indicators['demandes']);
            self::assertTrue($this->figure($indicators, 'atterrissage')['calculable']);
        });
    }

    public function testPrj02AProjectWithoutRemainingWorkAnswers200WithANotComputableLandingAndARequestToEnterIt(): void
    {
        $this->withProject('T902', '30', null, function (): void {
            $this->loginAs(self::MANAGER_C01);
            $this->client->request('GET', '/api/projets/T902');

            self::assertResponseStatusCodeSame(200);
            $indicators = $this->indicators();
            self::assertNull($indicators['reste_a_faire']);
            self::assertFalse($this->figure($indicators, 'atterrissage')['calculable']);
            self::assertSame('orange', $indicators['statut_minimal']);
            self::assertSame(['Saisir le reste à faire du projet.'], $indicators['demandes']);
        });
    }

    public function testPrj02AProjectWithNothingConsumedAndNothingLeftHasZeroPercentProgress(): void
    {
        $this->withProject('T903', '30', '0', function (): void {
            $this->loginAs(self::MANAGER_C01);
            $this->client->request('GET', '/api/projets/T903');

            self::assertResponseStatusCodeSame(200);
            self::assertSame(0.0, $this->figure($this->indicators(), 'avancement')['valeur']);
        });
    }

    public function testPrj02TheProjectPageDoesNotFailOnAProjectWithoutSoldDays(): void
    {
        $this->withProject('T904', null, '10', function (): void {
            $this->loginAs(self::MANAGER_C01);
            $this->client->request('GET', '/projets/T904');

            self::assertResponseStatusCodeSame(200);
        });
    }

    public function testPrj02AnotherManagersProjectStays404AndCarriesNoIndicator(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', '/api/projets/P005');

        self::assertResponseStatusCodeSame(404);
        self::assertStringNotContainsString('atterrissage', (string) $this->client->getResponse()->getContent());
    }

    /** @return array<mixed, mixed> */
    private function expected(string $id): array
    {
        $oracle = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($oracle);
        self::assertIsArray($oracle['projets']);
        self::assertIsArray($oracle['projets'][$id]);

        return $oracle['projets'][$id];
    }

    /** @return array<mixed, mixed> */
    private function indicators(): array
    {
        $indicators = $this->json()['indicateurs'] ?? null;
        self::assertIsArray($indicators);

        return $indicators;
    }

    /**
     * @param array<mixed, mixed> $indicators
     *
     * @return array<mixed, mixed>
     */
    private function figure(array $indicators, string $field): array
    {
        self::assertIsArray($indicators[$field]);

        return $indicators[$field];
    }

    /** The fixture guard reloads the dataset when a project is left behind, so always clean up. */
    private function withProject(string $id, ?string $soldDays, ?string $remaining, \Closure $assertions): void
    {
        $db = $this->connection();
        $db->insert('projets', ['id' => $id, 'nom' => 'Projet de test', 'client' => 'Client de test', 'type' => 'Forfait', 'chef_de_projet_id' => 'C01', 'jours_vendus' => $soldDays, 'montant_contrat' => '10000', 'statut' => 'actif', 'prochain_jalon' => 'Livraison', 'date_jalon' => '2027-03-01']);
        if (null !== $remaining) {
            $db->insert('reste_a_faire', ['projet_id' => $id, 'lot' => 'Global', 'date_saisie' => '2027-01-11', 'jours' => $remaining, 'auteur_id' => 'C01']);
        }
        try {
            $assertions();
        } finally {
            $db->delete('reste_a_faire', ['projet_id' => $id]);
            $db->delete('projets', ['id' => $id]);
        }
    }
}
