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
 * US-012 / FIN-04: the billing schedule of a project in a real browser: its alert and its states
 * readable in both themes and named in words, the project links crossed with the keyboard, and a
 * produced revenue that cannot be calculated written in words with no status colour.
 */
#[Group('panther')]
final class BillingScheduleScreenTest extends PantherTestCase
{
    private const MANAGER = 'camille.roux@example.invalid';
    private const MINIMUM_CONTRAST = 4.5;
    private const DEFAULT_DATE = '2031-03-05';

    private string $password;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        (new CommandTester((new Application($kernel))->find('app:dataset:load')))->execute([]);
        $this->connection()->executeStatement("DELETE FROM reste_a_faire WHERE projet_id = 'P004'");
        $this->connection()->executeStatement('TRUNCATE journal_acces, utilisateurs RESTART IDENTITY');
        $this->password = bin2hex(random_bytes(12));
        self::getContainer()->get(UserProvisioner::class)->create('U01', self::MANAGER, 'Camille Roux', Role::ChefDeProjet, 'C01', $this->password);
        self::ensureKernelShutdown();
    }

    protected function tearDown(): void
    {
        // The browser server reads the reference date when it starts: stop it so the next test starts from its own date.
        self::stopWebServer();
        putenv('REFERENCE_DATE=' . self::DEFAULT_DATE);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = self::DEFAULT_DATE;
        parent::tearDown();
    }

    /** @return iterable<string, array{string}> */
    public static function themes(): iterable
    {
        yield 'light' => ['light'];
        yield 'dark' => ['dark'];
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function alerts(): iterable
    {
        // P001 "Recette usager" was due on 05/02/2027 and is still not invoiced.
        yield 'light, 20 days late' => ['light', '2027-02-25', 'Critique'];
        yield 'dark, 20 days late' => ['dark', '2027-02-25', 'Critique'];
        yield 'light, 7 days late' => ['light', '2027-02-12', 'À surveiller'];
        yield 'dark, 7 days late' => ['dark', '2027-02-12', 'À surveiller'];
    }

    #[DataProvider('alerts')]
    public function testTheAlertAndTheStatesAreReadableInBothThemesAndNamedInWords(string $theme, string $date, string $word): void
    {
        $client = $this->schedule('P001', $date);
        $this->useTheme($client, $theme);

        $chip = $client->getWebDriver()->findElement(WebDriverBy::cssSelector('.billing-alert .chip'));
        self::assertSame($word, trim($chip->getText()), 'a word names the severity of the alert');
        self::assertNotSame('', trim($client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-alert]'))->getText()), 'a sentence explains it');
        foreach (['the alert' => '.billing-alert .chip, [data-alert]', 'the figures' => '.billing-figures dt, .billing-figures dd', 'the states and delays' => '[data-state], [data-late]', 'the table' => 'td, tbody th'] as $what => $selector) {
            self::assertSame([], $this->faint($this->contrasts($client, $selector), self::MINIMUM_CONTRAST), "$what are too faint in the $theme theme");
        }
    }

    public function testEveryStateIsAWordAndEveryDelayIsWritten(): void
    {
        $client = $this->schedule('P001', '2027-02-25');

        foreach ($client->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-state]')) as $state) {
            self::assertContains(trim($state->getText()), ['Encaissée', 'Facturée', 'À facturer'], 'the state is a word, not a colour');
        }
        $late = $client->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-late]'));
        self::assertNotEmpty($late);
        foreach ($late as $delay) {
            self::assertMatchesRegularExpression('/^\d+ jours? de retard$/u', trim($delay->getText()), 'a coloured delay is also a sentence');
        }
    }

    public function testTheProjectsAreCrossedWithTheKeyboardAndEveryStopIsOutlined(): void
    {
        $client = $this->schedule('', '2027-02-25');

        $stops = $this->crossWithTheKeyboard($client, 16);

        self::assertGreaterThan(8, count(array_unique($stops)), 'the keyboard moves through the page instead of getting stuck');
        foreach ($stops as $stop) {
            self::assertMatchesRegularExpression('/\|solid\|[1-9]/', $stop, "a keyboard stop draws no outline: $stop");
        }
        self::assertNotEmpty(array_filter($stops, static fn(string $stop): bool => str_contains($stop, 'A/echeancier/P00')), 'the link to the schedule of a project is reached');
    }

    public function testARevenueThatCannotBeCalculatedIsWrittenInWordsAndHasNoStatusColour(): void
    {
        $client = $this->schedule('P004', '2027-02-25');
        $normal = $client->executeScript('return getComputedStyle(document.querySelector("[data-invoiced]")).color;');

        foreach (['[data-produced]', '[data-remaining]'] as $selector) {
            $figure = $client->getWebDriver()->findElement(WebDriverBy::cssSelector($selector));
            self::assertSame('non calculable', trim($figure->getText()));
            self::assertSame($normal, $client->executeScript('return getComputedStyle(arguments[0]).color;', [$figure]), 'no status colour on a value that cannot be calculated');
        }
        self::assertStringContainsString('Saisir le reste à faire', $client->getWebDriver()->findElement(WebDriverBy::cssSelector('.billing-figures ~ .hint'))->getText(), 'the correction to make is written');
    }

    private function schedule(string $projectId, string $date): Client
    {
        $this->useReferenceDate($date);
        $client = $this->signedIn();
        $client->request('GET', '' === $projectId ? '/echeancier' : '/echeancier/' . $projectId);
        $client->waitFor('[data-schedule]');

        return $client;
    }

    private function useTheme(Client $client, string $theme): void
    {
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-theme-choice="' . $theme . '"]'))->click();
        $client->waitFor('html[data-theme="' . $theme . '"]');
    }

    /**
     * WCAG contrast ratio of the text of every visible element matching the selector, against the
     * background it really sits on (the nearest opaque ancestor) and, when asked, against one more
     * colour painted behind it (a hatch stripe). The worst ratio is kept.
     *
     * @return list<array{string, float}> the text of each element and its worst ratio
     */
    private function contrasts(Client $client, string $selector, ?string $alsoAgainst = null): array
    {
        $rows = $client->executeScript(<<<'JS'
            const [selector, also] = arguments;
            const channels = (c) => c.match(/[\d.]+/g).slice(0, 3).map(Number);
            const lum = (c) => { const [r, g, b] = channels(c).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
            const background = (e) => { while (e) { const c = getComputedStyle(e).backgroundColor; if (!/rgba\(.*, 0\)|transparent/.test(c)) { return c; } e = e.parentElement; } return 'rgb(255, 255, 255)'; };
            const resolve = (name) => { const p = document.createElement('span'); p.style.color = 'var(' + name + ')'; document.body.append(p); const c = getComputedStyle(p).color; p.remove(); return c; };
            const ratio = (fg, bg) => { const [a, b] = [lum(fg), lum(bg)].sort((x, y) => y - x); return (a + 0.05) / (b + 0.05); };
            return [...document.querySelectorAll(selector)].filter((e) => e.offsetParent !== null && (e.textContent.trim() !== '' || e.matches('input'))).map((e) => {
                const fg = getComputedStyle(e).color;
                const worst = Math.min(ratio(fg, background(e)), also ? ratio(fg, resolve(also)) : 99);
                return [(e.textContent.trim() || e.value || e.name || '').replace(/\s+/g, ' '), worst];
            });
            JS, [$selector, $alsoAgainst]);

        self::assertIsArray($rows);
        self::assertNotEmpty($rows, "nothing visible matches $selector");

        $measures = [];
        foreach ($rows as $row) {
            self::assertIsArray($row);
            self::assertIsString($row[0]);
            self::assertIsNumeric($row[1]);
            $measures[] = [$row[0], (float) $row[1]];
        }

        return $measures;
    }

    /**
     * @param list<array{string, float}> $measures
     *
     * @return list<string> the elements below the minimum, with their ratio
     */
    private function faint(array $measures, float $minimum): array
    {
        return array_values(array_map(
            static fn(array $m): string => sprintf('« %s » %.2f:1', $m[0], $m[1]),
            array_filter($measures, static fn(array $m): bool => $m[1] < $minimum),
        ));
    }

    /**
     * Presses Tab $presses times and returns each stop as "tag+target|outline style|outline width".
     *
     * @return list<string>
     */
    private function crossWithTheKeyboard(Client $client, int $presses): array
    {
        $stops = [];
        for ($i = 0; $i < $presses; ++$i) {
            $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
            $stop = $client->executeScript('const e = document.activeElement; const s = getComputedStyle(e); return [e.tagName + (e.getAttribute("href") ?? "") + (e.id ? "#" + e.id : "") + (e.getAttribute("data-theme-choice") ?? ""), s.outlineStyle, s.outlineWidth].join("|");');
            // Until the first key lands, the focus is still on the document itself: that is not a stop.
            if (\is_string($stop) && !str_starts_with($stop, 'BODY')) {
                $stops[] = $stop;
            }
        }

        return $stops;
    }

    private function signedIn(): Client
    {
        $client = self::createPantherClient();
        // The browser is shared by the tests of the class: start each one signed out.
        $client->request('GET', '/connexion');
        $client->getWebDriver()->manage()->deleteAllCookies();
        $client->request('GET', '/connexion');
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(self::MANAGER);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys($this->password);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::ENTER);
        $client->wait()->until(static fn(): bool => str_contains($client->getCurrentURL(), '/accueil'));

        return $client;
    }

    private function useReferenceDate(string $date): void
    {
        // Time is injected, never read from the clock: the server of the browser starts with this date.
        putenv('REFERENCE_DATE=' . $date);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = $date;
    }

    private function connection(): Connection
    {
        $connection = self::getContainer()->get('doctrine')->getConnection();
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }
}
