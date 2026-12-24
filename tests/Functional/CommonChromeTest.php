<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The chrome every connected screen shares, as docs/04 describes it.
 *
 * Each screen used to carry its own shell, so the mockup's icons, search field and avatar were
 * missing and the two sections had already begun to diverge. These tests pin the frame itself.
 */
final class CommonChromeTest extends AccesWebTestCase
{
    /** @return iterable<string, array{string}> */
    public static function connectedScreens(): iterable
    {
        yield 'accueil' => ['/accueil'];
        yield 'fiche projet' => ['/projets/P001'];
        yield 'imports' => ['/imports'];
    }

    #[DataProvider('connectedScreens')]
    public function testEveryNavigationEntryCarriesAnIcon(string $path): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', $path);

        $entries = $crawler->filter('nav[aria-label="Navigation principale"] a');
        self::assertGreaterThan(0, $entries->count());
        self::assertSame(
            $entries->count(),
            $entries->filter('svg[aria-hidden="true"]')->count(),
            'A navigation entry without its icon: docs/04 asks for one in front of each.',
        );
    }

    #[DataProvider('connectedScreens')]
    public function testTheTopBarNamesThePersonAndTheirProfile(string $path): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', $path);

        self::assertSame('DF', $crawler->filter('[data-avatar]')->text(), 'The avatar shows the initials.');
        self::assertStringContainsString('Direction (compte fictif)', $crawler->filter('header')->text());
        self::assertStringContainsString('Directeur', $crawler->filter('header')->text());
    }

    #[DataProvider('connectedScreens')]
    public function testTheTopBarOffersTheSearchAndRecallsTheFictionalData(string $path): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', $path);

        self::assertCount(1, $crawler->filter('header input[type="search"]'));
        self::assertStringContainsString('Données fictives', $crawler->filter('header')->text());
    }

    #[DataProvider('connectedScreens')]
    public function testEveryScreenHasExactlyOnePageTitle(string $path): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', $path);

        self::assertCount(1, $crawler->filter('main h1'));
    }

    #[DataProvider('connectedScreens')]
    public function testEveryScreenOffersTheSameTwoChoiceThemeControl(string $path): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', $path);

        // The import screens used to carry a different control from the rest: two links driven by
        // a query string, against a single toggling button elsewhere. One control, one mechanism.
        $choices = $crawler->filter('header [role="group"][aria-label="Thème"] [data-theme-choice]');
        self::assertCount(2, $choices);
        self::assertSame(['light', 'dark'], $choices->extract(['data-theme-choice']));
        self::assertCount(2, $choices->filter('svg[aria-hidden="true"]'));
    }

    public function testADriftPastTheCriticalThresholdIsShownInItsStatusColour(): void
    {
        $this->loginAs(self::MANAGER_C01);

        // P001 drifts by +12.5 %, past the 10 % of docs/02.
        $crawler = $this->client->request('GET', '/projets/P001');

        $badge = $crawler->filter('[data-figure="atterrissage"] .chip');
        self::assertStringContainsString('chip-critical', (string) $badge->attr('class'));
        // The colour is never the only signal (docs/04): the status is said in words too.
        self::assertStringContainsString('Critique', $badge->text());
    }

    public function testTheProjectSheetSaysWhereItSitsWithABreadcrumb(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets/P001');

        $breadcrumb = $crawler->filter('nav[aria-label="Fil d\'Ariane"]');
        self::assertCount(1, $breadcrumb);
        self::assertStringContainsString('Accueil', $breadcrumb->text());
        self::assertStringContainsString('Portail adhérents', $breadcrumb->text());
    }
}
