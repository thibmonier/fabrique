<?php

declare(strict_types=1);

namespace App\Tests\Panther;

use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

/**
 * US-016 (FR-030, FR-031, DES-02): the application opens in the light theme whatever the system
 * prefers, and the choice of the dark theme is kept.
 *
 * Not covered, on purpose: "the chart keeps its light background". No chart exists yet, and a
 * test that passes without its subject proves the opposite of what it claims. It moves to US-017
 * (docs/04, section "Thème par défaut et choix conservé").
 */
#[Group('panther')]
final class ThemeTest extends PantherTestCase
{
    public function testTheApplicationOpensLightEvenWhenTheSystemPrefersDark(): void
    {
        $client = $this->clientWithSystemPreferringDark();
        $client->request('GET', '/connexion');

        // Guards the test itself: without a dark system the assertion below proves nothing.
        self::assertTrue(
            $client->executeScript('return window.matchMedia("(prefers-color-scheme: dark)").matches;'),
            'The browser must really report a dark system, or this test cannot fail.',
        );
        self::assertSame('light', $this->theme($client));
    }

    public function testChoosingDarkSwitchesTheInterfaceToDark(): void
    {
        $client = $this->clientWithSystemPreferringDark();
        $client->request('GET', '/connexion');
        self::assertSame('light', $this->theme($client));

        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-theme-choice="dark"]'))->click();
        $client->waitFor('html[data-theme="dark"]');

        self::assertSame('dark', $this->theme($client));
    }

    public function testTheDarkChoiceIsKeptInANewVisit(): void
    {
        $client = $this->clientWithSystemPreferringDark();
        $client->request('GET', '/connexion');
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-theme-choice="dark"]'))->click();
        $client->waitFor('html[data-theme="dark"]');

        $client->request('GET', '/connexion');

        self::assertSame('dark', $this->theme($client));
    }

    public function testAnUnreadablePreferenceFallsBackToLightWithoutError(): void
    {
        $client = $this->clientWithSystemPreferringDark();
        $client->request('GET', '/connexion');
        $client->executeScript('window.localStorage.setItem("theme", "{corrupted:");');

        $client->request('GET', '/connexion');

        self::assertSame('light', $this->theme($client));
        self::assertSame([], $client->getWebDriver()->findElements(WebDriverBy::cssSelector('[role="alert"]')));
    }

    private function clientWithSystemPreferringDark(): Client
    {
        $client = self::createPantherClient();
        $client->request('GET', '/connexion');
        $client->executeScript('window.localStorage.clear();');

        // Emulated at the browser level, so the media query answers "dark" exactly as it would on a
        // dark system; it survives navigations within this session.
        $driver = $client->getWebDriver();
        self::assertInstanceOf(RemoteWebDriver::class, $driver);
        (new ChromeDevToolsDriver($driver))->execute('Emulation.setEmulatedMedia', [
            'features' => [['name' => 'prefers-color-scheme', 'value' => 'dark']],
        ]);

        return $client;
    }

    private function theme(Client $client): ?string
    {
        return $client->getWebDriver()->findElement(WebDriverBy::tagName('html'))->getAttribute('data-theme');
    }
}
