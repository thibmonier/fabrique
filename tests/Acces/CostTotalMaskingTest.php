<?php

declare(strict_types=1);

namespace App\Tests\Acces;

/**
 * US-008, scenario "Total déductible du coût d'une personne" (NFR-006), on the API. The filter
 * narrows the total first; the masking then judges what is left. Dataset: every profile costs
 * 410 EUR/day; P001 consumed 214 days (C05 + C06 + C07 + C08).
 */
final class CostTotalMaskingTest extends AccesWebTestCase
{
    public function testTotalOverSeveralPeopleIsShownToTheProjectManager(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/couts/total?projet=P001');

        self::assertResponseIsSuccessful();
        self::assertSame(['montant' => 87740.0, 'masque' => false, 'motif' => null, 'jours' => 214.0], $this->json());
    }

    public function testFilterLeavingOnePersonMasksTheTotalAndSaysWhy(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/couts/total?projet=P001&collaborateur=C06');

        self::assertResponseIsSuccessful();
        $body = $this->json();
        self::assertNull($body['montant']);
        self::assertTrue($body['masque']);
        self::assertIsString($body['motif']);
        self::assertStringContainsString('une seule personne', $body['motif']);
        self::assertStringNotContainsString('29930', (string) $this->client->getResponse()->getContent());
    }

    public function testSiteFilterThatLeavesOnePersonIsMaskedToo(): void
    {
        $this->loginAs(self::MANAGER_C01);
        // On P001, only C06 works at Site B: the site filter narrows the total to one person.
        $this->client->request('GET', '/api/couts/total?projet=P001&site=Site%20B');

        self::assertTrue($this->json()['masque']);
    }

    public function testMaskingAppliesAfterVisibilityFiltering(): void
    {
        $this->loginAs(self::MANAGER_C01);
        // C05 worked 85 days on C01's P001 only. Whatever the other managers' projects hold, the
        // total is over C05 alone: masked. The director, who may know daily costs, sees it.
        $this->client->request('GET', '/api/couts/total?collaborateur=C05');
        $manager = $this->json();
        $this->logoutClient();
        $this->loginAs(self::DIRECTOR);
        $this->client->request('GET', '/api/couts/total?collaborateur=C05');

        self::assertTrue($manager['masque']);
        self::assertSame(['montant' => 34850.0, 'masque' => false, 'motif' => null, 'jours' => 85.0], $this->json());
    }

    public function testSingleProfileTotalIsMaskedBecauseItWouldRevealTheDailyCost(): void
    {
        $this->loginAs(self::MANAGER_C01);
        // P004: two people, both "Dév. back": total / days = the profile's daily cost.
        $this->client->request('GET', '/api/couts/total?projet=P004');

        $body = $this->json();
        self::assertTrue($body['masque']);
        self::assertIsString($body['motif']);
        self::assertStringContainsString('un seul profil', $body['motif']);
    }

    public function testTotalNeverCoversAnotherManagersProjects(): void
    {
        $this->loginAs(self::MANAGER_C02);
        // C05 worked on P001 (C01's project) only: for C02 the visible total is empty, not masked.
        $this->client->request('GET', '/api/couts/total?collaborateur=C05');

        self::assertSame(['montant' => 0.0, 'masque' => false, 'motif' => null, 'jours' => 0.0], $this->json());
    }

    public function testCostTotalOfAnotherManagersProjectIsNotFound(): void
    {
        $this->loginAs(self::MANAGER_C02);
        $this->client->request('GET', '/api/couts/total?projet=P001');

        self::assertResponseStatusCodeSame(404);
    }

    public function testUnauthenticatedCostTotalIsRefused(): void
    {
        $this->client->request('GET', '/api/couts/total');

        self::assertResponseStatusCodeSame(401);
    }
}
