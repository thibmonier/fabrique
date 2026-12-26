<?php

declare(strict_types=1);

namespace App\Tests\Panther;

use App\Acces\Domain\Role;
use App\Acces\Security\UserProvisioner;
use Doctrine\DBAL\Connection;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

/**
 * TASK-068, US-006: the calculation behind a margin opens from the figure with the keyboard alone,
 * closes the same way, and stays readable in both themes.
 */
#[Group('panther')]
final class MarginCalculationScreenTest extends PantherTestCase
{
    private const MANAGER = 'camille.roux@example.invalid';
    private const SUMMARY = '[data-figure="marge_terminaison"] summary';

    private string $password;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        (new CommandTester((new Application($kernel))->find('app:dataset:load')))->execute([]);
        $this->connection()->executeStatement('TRUNCATE journal_acces, utilisateurs RESTART IDENTITY');
        $this->password = bin2hex(random_bytes(12));
        self::getContainer()->get(UserProvisioner::class)->create('U01', self::MANAGER, 'Camille Roux', Role::ChefDeProjet, 'C01', $this->password);
        self::ensureKernelShutdown();
    }

    public function testTheCalculationOpensAndClosesFromTheFigureWithTheKeyboard(): void
    {
        $client = $this->sheet();

        $this->tabTo($client, self::SUMMARY);
        self::assertFalse($this->isOpen($client), 'closed until asked');

        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::ENTER);
        self::assertTrue($this->isOpen($client), 'Enter opens it');
        $terms = $client->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-figure="marge_terminaison"] [data-term]'));
        self::assertGreaterThanOrEqual(4, count($terms));
        foreach ($terms as $term) {
            self::assertTrue($term->isDisplayed(), 'each term is visible once opened');
        }

        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::SPACE);
        self::assertFalse($this->isOpen($client), 'Space closes it');
    }

    /** @return iterable<string, array{string}> */
    public static function themes(): iterable
    {
        yield 'light' => ['light'];
        yield 'dark' => ['dark'];
    }

    #[DataProvider('themes')]
    public function testTheCalculationIsReadableInBothThemes(string $theme): void
    {
        $client = $this->sheet();
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-theme-choice="' . $theme . '"]'))->click();
        $client->waitFor('html[data-theme="' . $theme . '"]');
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector(self::SUMMARY))->click();

        $ratios = $client->executeScript(<<<'JS'
            const lum = (c) => { const [r, g, b] = c.match(/[\d.]+/g).slice(0, 3).map(Number).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
            const background = (e) => { while (e) { const c = getComputedStyle(e).backgroundColor; if (!/rgba\(.*, 0\)|transparent/.test(c)) { return c; } e = e.parentElement; } return 'rgb(255, 255, 255)'; };
            return [...document.querySelectorAll('[data-figure="marge_terminaison"] [data-formula], [data-figure="marge_terminaison"] dt, [data-figure="marge_terminaison"] dd, [data-figure="marge_terminaison"] .calculation-toggle')].map((e) => {
                const [a, b] = [lum(getComputedStyle(e).color), lum(background(e))].sort((x, y) => y - x);
                return (a + 0.05) / (b + 0.05);
            });
            JS);

        self::assertIsArray($ratios);
        self::assertNotEmpty($ratios);
        foreach ($ratios as $ratio) {
            self::assertGreaterThanOrEqual(4.5, $ratio, "a part of the calculation is too faint in the $theme theme");
        }
    }

    private function tabTo(Client $client, string $selector): void
    {
        for ($i = 0; $i < 60; ++$i) {
            $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
            if (true === $client->executeScript('return document.activeElement.matches(arguments[0]);', [$selector])) {
                return;
            }
        }
        self::fail("the keyboard never reaches $selector");
    }

    private function isOpen(Client $client): bool
    {
        return true === $client->executeScript('return document.querySelector("[data-figure=\"marge_terminaison\"] details").open;');
    }

    private function sheet(): Client
    {
        $client = self::createPantherClient();
        $client->request('GET', '/connexion');
        $client->getWebDriver()->manage()->deleteAllCookies();
        $client->request('GET', '/connexion');
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(self::MANAGER);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys($this->password);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::ENTER);
        $client->wait()->until(static fn(): bool => str_contains($client->getCurrentURL(), '/accueil'));
        $client->request('GET', '/projets/P001');
        $client->waitFor('[data-figure="marge_terminaison"]');

        return $client;
    }

    private function connection(): Connection
    {
        $connection = self::getContainer()->get('doctrine')->getConnection();
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }
}
