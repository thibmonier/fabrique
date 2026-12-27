<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;

/**
 * The search field of the shared top bar (docs/04). It filters the portfolio the person is already
 * allowed to see, so it can only ever narrow that list, never widen it.
 */
final class PortfolioSearchTest extends AccesWebTestCase
{
    public function testItKeepsOnlyTheProjectsWhoseNameMatches(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil?q=intranet');

        // The search narrows the list of projects. The alerts and figures above it (US-023) are the
        // manager's whole watch-list: an alert about a project does not vanish because of a search.
        self::assertStringContainsString('Refonte intranet', $crawler->filter('section[aria-labelledby="projets"]')->text());
        self::assertStringNotContainsString('Portail adhérents', $crawler->filter('section[aria-labelledby="projets"]')->text());
    }

    public function testItAlsoMatchesTheClient(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil?q=armor');

        self::assertStringContainsString('Portail adhérents', $crawler->filter('main')->text());
    }

    public function testItNeverReachesBeyondWhatThePersonMaySee(): void
    {
        $this->loginAs(self::MANAGER_C01);

        // P005 belongs to another manager: searching its name must not reveal it.
        $crawler = $this->client->request('GET', '/accueil?q=logistique');

        self::assertStringNotContainsString('API logistique', $crawler->filter('main')->text());
        self::assertStringContainsString('Aucun projet ne correspond', $crawler->filter('main')->text());
    }

    public function testTheTotalsCoverTheRowsShown(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil?q=intranet');

        // A total sitting under a filtered table is read as the total of that table. Leaving the
        // whole portfolio's figures there would state a number that matches nothing on screen.
        $total = $crawler->filter('tfoot')->text();
        self::assertStringContainsString('180', $total);
        self::assertStringNotContainsString('1 040', $total);
    }

    public function testAnEmptySearchShowsTheWholePortfolio(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil?q=');

        self::assertStringContainsString('Portail adhérents', $crawler->filter('main')->text());
        self::assertStringContainsString('Refonte intranet', $crawler->filter('main')->text());
    }
}
