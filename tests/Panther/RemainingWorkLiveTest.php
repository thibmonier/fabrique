<?php

declare(strict_types=1);

namespace App\Tests\Panther;

use App\Acces\Domain\Role;
use App\Acces\Security\UserProvisioner;
use Doctrine\DBAL\Connection;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

/**
 * US-011 / TASK-083: in a real browser, with the keyboard alone, the remaining work of a lot is
 * entered and the figures change in the page without it being reloaded; a refused value shows its
 * message tied to the field, and nothing is lost. The browser also proves that the Live Component
 * script is served (a stale asset hash would answer 404 and leave a dead form).
 */
#[Group('panther')]
final class RemainingWorkLiveTest extends PantherTestCase
{
    private const MANAGER = 'camille.roux@example.invalid';

    private string $password;

    protected function setUp(): void
    {
        $this->loadDataset();
        $this->connection()->executeStatement('TRUNCATE journal_acces, utilisateurs RESTART IDENTITY');
        $this->password = bin2hex(random_bytes(12));
        self::getContainer()->get(UserProvisioner::class)->create('U01', self::MANAGER, 'Camille Roux', Role::ChefDeProjet, 'C01', $this->password);
        self::ensureKernelShutdown();
    }

    protected function tearDown(): void
    {
        // The test wrote to the fixture table the other suites read: put the dataset back.
        $this->loadDataset();
        self::ensureKernelShutdown();
        parent::tearDown();
    }

    public function testTheRemainingWorkIsEnteredWithTheKeyboardAndTheFiguresChangeWithoutReloading(): void
    {
        $client = $this->sheet();
        $before = $this->remaining($client);
        $client->executeScript('window.__sameDocument = true;');

        $this->tabTo($client, '#rf-lot');
        $this->type($client, 'Recette', WebDriverKeys::TAB);
        $this->type($client, '42,5', WebDriverKeys::ENTER);
        $client->waitFor('[data-saved]');

        self::assertTrue(true === $client->executeScript('return window.__sameDocument === true;'), 'the page was not reloaded');
        self::assertStringContainsString('42,5 restants', $this->remaining($client), 'the remaining work is now the lot entered');
        self::assertNotSame($before, $this->remaining($client));
        self::assertStringContainsString('Camille Roux', $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-lot="Recette"] [data-entry]'))->getText());
    }

    public function testARefusedValueShowsItsMessageOnTheFieldAndKeepsWhatWasThere(): void
    {
        $client = $this->sheet();
        $before = $this->remaining($client);

        $this->tabTo($client, '#rf-lot');
        $this->type($client, 'Recette', WebDriverKeys::TAB);
        $this->type($client, '-3', WebDriverKeys::ENTER);
        $client->waitFor('[data-error]');

        $message = $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-error]'));
        self::assertStringContainsString('négatif', $message->getText());
        $field = $client->getWebDriver()->findElement(WebDriverBy::id('rf-jours'));
        self::assertSame('true', $field->getAttribute('aria-invalid'));
        self::assertSame($message->getAttribute('id'), $field->getAttribute('aria-describedby'));
        self::assertSame($before, $this->remaining($client), 'the figures are untouched');
    }

    /** The remaining work has no card of its own: it lives in the landing's sub-line (US-035). */
    private function remaining(Client $client): string
    {
        return trim($client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-figure="atterrissage"] .figure-hint'))->getText());
    }

    private function type(Client $client, string $text, string $then): void
    {
        $active = $client->getWebDriver()->switchTo()->activeElement();
        $active->sendKeys($text);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys($then);
    }

    private function tabTo(Client $client, string $selector): void
    {
        for ($i = 0; $i < 80; ++$i) {
            $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
            if (true === $client->executeScript('return document.activeElement.matches(arguments[0]);', [$selector])) {
                return;
            }
        }
        self::fail("the keyboard never reaches $selector");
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
        $client->waitFor('[data-figure="atterrissage"]');

        return $client;
    }

    private function loadDataset(): void
    {
        $kernel = self::bootKernel();
        (new CommandTester((new Application($kernel))->find('app:dataset:load')))->execute([]);
    }

    private function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
