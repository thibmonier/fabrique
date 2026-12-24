<?php

declare(strict_types=1);

namespace App\Tests\Panther;

use App\Acces\Domain\Role;
use App\Acces\Security\UserProvisioner;
use Doctrine\DBAL\Connection;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

/**
 * Keyboard accessibility, driven through a real browser.
 *
 * The Definition of Done asks every screen to be usable with the keyboard. BrowserKit cannot
 * answer that question: it renders no CSS, runs no JavaScript and presses no key. Only a real
 * browser moves focus, applies :focus-visible and tells us what the focused element is, so this
 * is the only kind of test that can check the criterion at all (NFR-017, ACC-01).
 */
#[Group('panther')]
final class KeyboardAccessibilityTest extends PantherTestCase
{
    private const MANAGER = 'camille.roux@example.invalid';

    private string $password;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection()->executeStatement('TRUNCATE journal_acces, utilisateurs RESTART IDENTITY');

        $this->password = bin2hex(random_bytes(12));
        self::getContainer()->get(UserProvisioner::class)
            ->create('U01', self::MANAGER, 'Camille Roux', Role::ChefDeProjet, 'C01', $this->password);
        self::ensureKernelShutdown();
    }

    public function testTheSignInFormIsFilledAndSubmittedWithTheKeyboardAlone(): void
    {
        $client = self::createPantherClient();
        $client->request('GET', '/connexion');

        // No click anywhere: the page autofocuses the e-mail field, and the keyboard alone has
        // to carry the user from there to a submitted form.
        $this->activeElement($client)->sendKeys(self::MANAGER);
        $this->activeElement($client)->sendKeys(WebDriverKeys::TAB);
        $this->activeElement($client)->sendKeys($this->password);
        $this->activeElement($client)->sendKeys(WebDriverKeys::ENTER);

        $client->waitFor('h1');
        self::assertStringNotContainsString('/connexion', $client->getCurrentURL());
    }

    public function testFocusStartsOnTheEmailFieldAndTabsThroughTheFormInOrder(): void
    {
        $client = self::createPantherClient();
        $client->request('GET', '/connexion');

        // The form autofocuses its first field, so a keyboard user types straight away.
        self::assertSame('email', $this->activeElement($client)->getAttribute('type'));

        $this->activeElement($client)->sendKeys(WebDriverKeys::TAB);
        self::assertSame('password', $this->activeElement($client)->getAttribute('type'));

        $this->activeElement($client)->sendKeys(WebDriverKeys::TAB);
        self::assertSame('submit', $this->activeElement($client)->getAttribute('type'));
    }

    public function testTheFocusedFieldIsVisiblyOutlined(): void
    {
        $client = self::createPantherClient();
        $client->request('GET', '/connexion');

        // The ring must be checked on focus the user moved with a key: :focus-visible does not
        // match an autofocused field, so reading the first field would measure the browser's
        // default and pass whatever the stylesheet says.
        $this->activeElement($client)->sendKeys(WebDriverKeys::TAB);

        $outline = $client->executeScript(
            'const s = getComputedStyle(document.activeElement);'
            . ' return [s.outlineStyle, s.outlineWidth].join("|");',
        );
        self::assertIsString($outline);
        self::assertMatchesRegularExpression(
            '/^solid\|[1-9]/',
            $outline,
            'The field focused with the keyboard draws no outline: a keyboard user cannot see where they are.',
        );
    }

    private function activeElement(Client $client): \Facebook\WebDriver\WebDriverElement
    {
        return $client->getWebDriver()->switchTo()->activeElement();
    }

    private function connection(): Connection
    {
        $connection = self::getContainer()->get('doctrine')->getConnection();
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }
}
