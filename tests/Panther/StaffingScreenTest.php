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
 * US-013 / PRJ-08: the staffing of a project in a real browser: firm, provisional and absence
 * readable in both themes and told apart by more than their hue, the uncovered need named in
 * words, and the page crossed with the keyboard alone.
 */
#[Group('panther')]
final class StaffingScreenTest extends PantherTestCase
{
    private const MANAGER = 'camille.roux@example.invalid';
    private const MINIMUM_CONTRAST = 4.5;
    private const DEFAULT_DATE = '2031-03-05';
    private const REFERENCE_DATE = '2027-01-18';
    private const CHIPS = '.staff-chip';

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

    #[DataProvider('themes')]
    public function testTheChipsAndTheGapsAreReadableInBothThemes(string $theme): void
    {
        $client = $this->staffing();
        $this->useTheme($client, $theme);

        // The provisional chip is hatched with the border colour: its text must stay readable on the stripe too.
        self::assertSame([], $this->faint($this->contrasts($client, 'td ' . self::CHIPS . ', ' . self::CHIPS . '.staff-firm', '--color-border'), self::MINIMUM_CONTRAST), "the chips are too faint in the $theme theme");
        self::assertSame([], $this->faint($this->contrasts($client, '[data-uncovered]'), self::MINIMUM_CONTRAST), "the uncovered need is too faint in the $theme theme");
        self::assertSame([], $this->faint($this->contrasts($client, '[data-legend] li, thead th, tbody th, tfoot th, tfoot td'), self::MINIMUM_CONTRAST), "the legend and the table are too faint in the $theme theme");
    }

    public function testFirmProvisionalAndAbsenceAreToldApartByMoreThanTheirHue(): void
    {
        $client = $this->staffing();

        $traits = [];
        foreach (['ferme' => '[data-status="ferme"]', 'provisoire' => '[data-status="provisoire"]', 'absence' => '[data-absence]'] as $kind => $selector) {
            $chip = $client->getWebDriver()->findElement(WebDriverBy::cssSelector('td ' . $selector));
            $trait = $client->executeScript('const s = getComputedStyle(arguments[0]); return [s.borderTopStyle, s.fontStyle, s.backgroundImage !== "none"].join("|");', [$chip]);
            self::assertIsString($trait);
            $traits[$kind] = $trait;
            self::assertMatchesRegularExpression('/^(Ferme|Provisoire|Absence) \d/u', trim($chip->getText()), 'a word starts every chip');
        }
        self::assertCount(3, array_unique($traits), 'the three kinds differ by a border, a hatch or a style, not only by their colour: ' . json_encode($traits));
        self::assertNotSame(explode('|', $traits['ferme'])[0], explode('|', $traits['provisoire'])[0], 'firm and provisional have different borders');
        self::assertStringEndsWith('|true', $traits['provisoire'], 'provisional is hatched');
    }

    public function testTheUncoveredNeedIsAWordAndNeverOnlyAColour(): void
    {
        $client = $this->staffing();

        $gaps = $client->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-uncovered]'));
        self::assertNotEmpty($gaps);
        foreach ($gaps as $gap) {
            self::assertMatchesRegularExpression('/^Manque \d+(,\d+)? j$/u', trim($gap->getText()));
        }
    }

    public function testTheLegendNamesTheThreeKinds(): void
    {
        $client = $this->staffing();

        $legend = $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-legend]'))->getText();
        foreach (['Ferme', 'Provisoire', 'Absence'] as $word) {
            self::assertStringContainsString($word, $legend);
        }
    }

    public function testTheStaffingIsCrossedWithTheKeyboardAloneAndEveryStopIsOutlined(): void
    {
        $client = $this->staffing();

        $stops = $this->crossWithTheKeyboard($client, 14);

        self::assertGreaterThan(8, count(array_unique($stops)), 'the keyboard moves through the page instead of getting stuck');
        foreach ($stops as $stop) {
            self::assertMatchesRegularExpression('/\|solid\|[1-9]/', $stop, "a keyboard stop draws no outline: $stop");
        }
        self::assertNotEmpty(array_filter($stops, static fn(string $stop): bool => str_contains($stop, 'A/projets/P001')), 'the link to the project is reached');
    }

    private function staffing(): Client
    {
        $this->useReferenceDate(self::REFERENCE_DATE);
        $client = $this->signedIn();
        $client->request('GET', '/staffing/P001');
        $client->waitFor('[data-person]');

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
