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
 * US-011: the remaining-work form of the project sheet in a real browser: readable in both themes,
 * reached and submitted with the keyboard alone with every stop outlined, its outcome written in
 * words, and a remaining work that does not exist yet written as not calculable with no status colour.
 * (The live behaviour itself is RemainingWorkLiveTest.)
 */
#[Group('panther')]
final class RemainingWorkFormScreenTest extends PantherTestCase
{
    private const MANAGER = 'camille.roux@example.invalid';
    private const MINIMUM_CONTRAST = 4.5;
    private const DEFAULT_DATE = '2031-03-05';
    private const REFERENCE_DATE = '2027-01-18';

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
        // The submit tests write to the table the other suites read: put the dataset back.
        $kernel = self::bootKernel();
        (new CommandTester((new Application($kernel))->find('app:dataset:load')))->execute([]);
        self::ensureKernelShutdown();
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

    #[DataProvider('themes')]
    public function testTheFormAndItsHistoryAreReadableInBothThemes(string $theme): void
    {
        $client = $this->sheet('P001');
        $this->useTheme($client, $theme);

        foreach (['the labels and texts' => '[data-remaining-work] h2, [data-remaining-work] h3, [data-remaining-work] label, [data-remaining-work] .muted, [data-remaining-work] caption', 'the fields' => '[data-remaining-work] input', 'the button' => '[data-remaining-work] button', 'the history' => '[data-remaining-work] td, [data-remaining-work] th'] as $what => $selector) {
            self::assertSame([], $this->faint($this->contrasts($client, $selector), self::MINIMUM_CONTRAST), "$what are too faint in the $theme theme");
        }
    }

    #[DataProvider('themes')]
    public function testTheOutcomesAreReadableInBothThemesAndWrittenInWords(string $theme): void
    {
        $client = $this->sheet('P001');
        $this->useTheme($client, $theme);

        $this->fill($client, 'Recette', '-3');
        $client->waitFor('[data-error]');
        $error = trim($client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-error]'))->getText());
        self::assertGreaterThan(20, mb_strlen($error), 'the refusal is a sentence, not a colour');
        self::assertSame([], $this->faint($this->contrasts($client, '[data-error]'), self::MINIMUM_CONTRAST), "the refusal is too faint in the $theme theme");

        $this->fill($client, 'Recette', '40');
        $client->waitFor('[data-saved]');
        self::assertStringContainsString('enregistré', $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-saved]'))->getText(), 'the confirmation is a sentence, not a colour');
        self::assertSame([], $this->faint($this->contrasts($client, '[data-saved]'), self::MINIMUM_CONTRAST), "the confirmation is too faint in the $theme theme");
    }

    public function testTheFormIsReachedAndSubmittedWithTheKeyboardAloneAndEveryStopIsOutlined(): void
    {
        $client = $this->sheet('P001');

        $stops = [];
        foreach (['#rf-lot', '#rf-jours', '[data-remaining-work] button[type="submit"]'] as $selector) {
            $this->tabTo($client, $selector);
            $stops[] = $client->executeScript('const s = getComputedStyle(document.activeElement); return [document.activeElement.tagName + (document.activeElement.id ? "#" + document.activeElement.id : ""), s.outlineStyle, s.outlineWidth].join("|");');
            if ('#rf-lot' === $selector) {
                $client->getWebDriver()->switchTo()->activeElement()->sendKeys('Recette');
            }
            if ('#rf-jours' === $selector) {
                $client->getWebDriver()->switchTo()->activeElement()->sendKeys('41,5');
            }
        }
        foreach ($stops as $stop) {
            self::assertIsString($stop);
            self::assertMatchesRegularExpression('/\|solid\|[1-9]/', $stop, "a form stop draws no outline: $stop");
        }

        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::ENTER);
        $client->waitFor('[data-saved]');
        // 84 + 34 of the other lots, plus the 41,5 just entered for Recette.
        self::assertStringContainsString('159,5 restants', trim($client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-figure="atterrissage"] .figure-hint'))->getText()));
    }

    public function testTheSheetIsCrossedWithTheKeyboardAndEveryStopIsOutlined(): void
    {
        $client = $this->sheet('P001');

        $stops = $this->crossWithTheKeyboard($client, 20);

        self::assertGreaterThan(8, count(array_unique($stops)), 'the keyboard moves through the page instead of getting stuck');
        foreach ($stops as $stop) {
            self::assertMatchesRegularExpression('/\|solid\|[1-9]/', $stop, "a keyboard stop draws no outline: $stop");
        }
    }

    public function testARemainingWorkThatDoesNotExistYetIsWrittenAsNotCalculableWithNoStatusColour(): void
    {
        $client = $this->sheet('P004');

        $figure = $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-figure="atterrissage"]'));
        self::assertStringContainsString('non calculable', mb_strtolower($figure->getText()), 'the reason is written in words');
        $value = $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-figure="atterrissage"] [data-figure-value]'));
        self::assertStringNotContainsString('num-', (string) $value->getAttribute('class'), 'no status colour on a value that cannot be calculated');
        self::assertStringContainsString('Aucune saisie', $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-no-history]'))->getText(), 'the empty history says what to do');
    }

    private function fill(Client $client, string $lot, string $days): void
    {
        $this->tabTo($client, '#rf-lot');
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::BACKSPACE . $lot);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys($days);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::ENTER);
    }

    private function sheet(string $projectId): Client
    {
        $this->useReferenceDate(self::REFERENCE_DATE);
        $client = $this->signedIn();
        $client->request('GET', '/projets/' . $projectId);
        $client->waitFor('[data-remaining-work]');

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
