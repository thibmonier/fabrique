<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;

/**
 * TASK-030, ACC-01: the login journey of both profiles, from the form to the profile's home page,
 * following redirects the way a browser does.
 *
 * shortcut: this drives the HTTP kernel with BrowserKit, not a real browser (no JavaScript, no
 * rendering, no real keyboard). Add Symfony Panther, and a Chrome in the image, for the keyboard
 * and theme checks; until then those are checked by reading the markup (labels, order, focus).
 */
final class LoginTest extends AccesWebTestCase
{
    public function testProjectManagerLogsInAndLandsOnTheirHomeWithOnlyTheirProjects(): void
    {
        $crawler = $this->client->request('GET', '/');
        self::assertResponseRedirects('/connexion');
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Connexion');

        $this->client->submit($crawler->selectButton('Se connecter')->form(['_username' => self::MANAGER_C01, '_password' => $this->password]));
        $this->client->followRedirect();

        self::assertRouteSame('app_home');
        self::assertSelectorTextContains('h1', 'sur vos 4 projets'); // US-023: the title states a fact, not the name of the screen
        self::assertCount(4, $this->client->getCrawler()->filter('tbody tr'));
        self::assertSelectorNotExists('a[href="/couts-profils"]');
    }

    public function testDirectorLogsInAndLandsOnTheirHomeWithEveryProject(): void
    {
        $crawler = $this->client->request('GET', '/connexion');
        $this->client->submit($crawler->selectButton('Se connecter')->form(['_username' => self::DIRECTOR, '_password' => $this->password]));
        $this->client->followRedirect();

        self::assertSelectorTextContains('h1', 'Accueil du directeur');
        self::assertCount(12, $this->client->getCrawler()->filter('tbody tr'));
        self::assertSelectorExists('a[href="/couts-profils"]');
        self::assertSelectorTextContains('body', 'Bientôt disponible');
    }

    public function testAlreadyLoggedInVisitorOfTheLoginPageIsSentHome(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/connexion');

        self::assertResponseRedirects('/accueil');
    }

    public function testLoginFormIsKeyboardUsableAndLabelled(): void
    {
        $crawler = $this->client->request('GET', '/connexion');

        // Every field has a visible label, the first one is focused, and tab order is the DOM order.
        self::assertCount(1, $crawler->filter('label[for=email]'));
        self::assertCount(1, $crawler->filter('label[for=motdepasse]'));
        self::assertCount(1, $crawler->filter('#email[autofocus][autocomplete=username]'));
        self::assertCount(1, $crawler->filter('#motdepasse[autocomplete=current-password]'));
        self::assertCount(0, $crawler->filter('[tabindex]:not([tabindex="-1"])'), 'No positive tabindex');
        $order = $crawler->filter('input:not([type=hidden]), button')->each(static fn($n): string => (string) ($n->attr('id') ?? $n->attr('type')));
        // Two more buttons: the theme control now offers both options instead of toggling one.
        self::assertSame(['email', 'motdepasse', 'submit', 'button', 'button'], $order);
        // Both themes: the page ships the theme switch and the attribute the stylesheet keys on.
        self::assertSelectorExists('html[data-theme]');
        self::assertSelectorExists('[role="group"][aria-label="Thème"] [data-theme-choice]');
    }

    public function testOpenApiContractDescribesLoginAndTheRightsGatedOperations(): void
    {
        $this->client->request('GET', '/api/docs.jsonopenapi');

        self::assertResponseIsSuccessful();
        $declared = $this->json()['paths'];
        self::assertIsArray($declared);
        $paths = array_keys($declared);
        foreach (['/api/login', '/api/logout', '/api/me', '/api/projets', '/api/projets/{id}', '/api/couts-profils', '/api/couts/total'] as $path) {
            self::assertContains($path, $paths);
        }
    }
}
