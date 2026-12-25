<?php

declare(strict_types=1);

namespace App\Tests\Panther;

use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Panther\PantherTestCase;

/**
 * The theme choice, in a real browser. BrowserKit runs no JavaScript, so it could only ever check
 * that the control is in the markup; whether a click changes the theme and survives the next page
 * needs a browser (DES-02).
 */
#[Group('panther')]
final class ThemeChoiceTest extends PantherTestCase
{
    public function testChoosingDarkAppliesItAndKeepsItOnTheNextPage(): void
    {
        $client = self::createPantherClient();
        $client->request('GET', '/connexion');

        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-theme-choice="dark"]'))->click();
        $client->waitFor('html[data-theme="dark"]');

        self::assertSame('dark', $this->theme($client));

        $client->request('GET', '/connexion');
        self::assertSame('dark', $this->theme($client), 'The choice is kept from one page to the next.');
    }

    public function testTheChosenOptionIsTheOneMarkedCurrent(): void
    {
        $client = self::createPantherClient();
        $client->request('GET', '/connexion');

        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-theme-choice="light"]'))->click();
        $client->waitFor('[data-theme-choice="light"][aria-current="true"]');

        $current = $client->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-theme-choice][aria-current="true"]'));
        self::assertCount(1, $current, 'Exactly one option is current, so the state is never ambiguous.');
        self::assertSame('light', $current[0]->getAttribute('data-theme-choice'));
    }

    private function theme(\Symfony\Component\Panther\Client $client): ?string
    {
        return $client->getWebDriver()->findElement(WebDriverBy::tagName('html'))->getAttribute('data-theme');
    }
}
