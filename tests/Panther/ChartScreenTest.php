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
 * US-036 / NFR-016, NFR-017 (TASK-115, TASK-116): the two charts of the project sheet in a real
 * browser, in both themes. Every series is measured with getComputedStyle against the surface it is
 * drawn on, never assumed from a token: it must keep 3:1, and the order of the series by contrast
 * must be the same in the light and in the dark theme (the audit of 26/12/2026 measured it inverted
 * on the staffing chips: "absence" at 11.5:1 ahead of "ferme" at 3.8:1).
 */
#[Group('panther')]
final class ChartScreenTest extends PantherTestCase
{
    private const MANAGER = 'camille.roux@example.invalid';
    private const MINIMUM_CONTRAST = 3.0;
    private const DEFAULT_DATE = '2031-03-05';
    private const REFERENCE_DATE = '2027-01-18';

    /** The series of each chart: the element that draws it, and the property that carries its colour. */
    private const SERIES = [
        'consommation' => [
            'consommé' => ['path[data-series="consomme"]', 'stroke'],
            'atterrissage' => ['path[data-series="atterrissage"]', 'stroke'],
            'vendu' => ['line[data-series="vendu"]', 'stroke'],
        ],
        'staffing' => [
            'ferme' => ['rect[data-series="ferme"]', 'fill'],
            'provisoire' => ['rect[data-series="provisoire"]', 'fill'],
            'besoin' => ['line[data-series="besoin"]', 'stroke'],
        ],
    ];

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

    /** Scénarios : La consommation cumulée face au vendu · Le staffing par semaine. */
    #[DataProvider('themes')]
    public function testBothChartsAreDrawnInEachTheme(string $theme): void
    {
        $client = $this->sheet($theme);

        foreach (array_keys(self::SERIES) as $chart) {
            $drawn = $client->executeScript('const s = document.querySelector(arguments[0] + " svg[data-chart-svg]"); if (!s) { return 0; } const b = s.getBoundingClientRect(); return b.width * b.height;', ['[data-chart="' . $chart . '"]']);
            self::assertIsNumeric($drawn);
            self::assertGreaterThan(10000, (float) $drawn, "Le graphique « $chart » est dessiné en thème $theme (surface mesurée, en px²).");
        }
    }

    /** Scénario : Lisible en thème sombre — chaque série garde 3:1 avec le fond du graphique. */
    #[DataProvider('themes')]
    public function testEverySeriesKeepsThreeToOneAgainstTheSurfaceOfItsChart(string $theme): void
    {
        $client = $this->sheet($theme);

        $faint = [];
        foreach (self::SERIES as $chart => $series) {
            foreach ($series as $name => $ratio) {
                $measured = $this->contrast($client, $chart, $ratio[0], $ratio[1]);
                if ($measured < self::MINIMUM_CONTRAST) {
                    $faint[] = sprintf('%s / %s : %.2f:1', $chart, $name, $measured);
                }
            }
        }

        self::assertSame([], $faint, "Séries sous 3:1 en thème $theme");
    }

    /** Critère : la hiérarchie visuelle est la même en clair et en sombre, séries des deux graphiques. */
    public function testTheSeriesKeepTheSameOrderOfContrastInBothThemes(): void
    {
        $orders = [];
        foreach (['light', 'dark'] as $theme) {
            $client = $this->sheet($theme);
            $measures = [];
            foreach (self::SERIES as $chart => $series) {
                foreach ($series as $name => $ratio) {
                    $measures[$chart . ' / ' . $name] = $this->contrast($client, $chart, $ratio[0], $ratio[1]);
                }
            }
            arsort($measures);
            $orders[$theme] = $measures;
        }

        self::assertSame(self::ranking($orders['light']), self::ranking($orders['dark']), sprintf(
            'La hiérarchie s’inverse entre les thèmes. Clair : %s. Sombre : %s.',
            json_encode(array_map(static fn(float $v): float => round($v, 2), $orders['light'])),
            json_encode(array_map(static fn(float $v): float => round($v, 2), $orders['dark'])),
        ));
    }

    /**
     * Critère de TASK-115 : l'audit du 26/12/2026 a mesuré la hiérarchie inversée sur les pastilles du
     * staffing, qui lisent les mêmes jetons --chart-* sur la surface sombre de la page.
     */
    public function testTheStaffingChipsKeepTheirHierarchyAndThreeToOneInBothThemes(): void
    {
        $orders = [];
        foreach (['light', 'dark'] as $theme) {
            $client = $this->staffingPage($theme);
            $measures = [];
            foreach (['ferme' => '.staff-firm', 'provisoire' => '.staff-provisional', 'absence' => '.staff-absence'] as $name => $selector) {
                $measures[$name] = $this->borderContrast($client, $selector);
            }
            // The absence is the neutral kind: it only has to stay the lowest (it is not a series of a chart, NFR-007).
            $faint = array_keys(array_filter(['ferme' => $measures['ferme'], 'provisoire' => $measures['provisoire']], static fn(float $v): bool => $v < self::MINIMUM_CONTRAST));
            self::assertSame([], $faint, "Bordures sous 3:1 en thème $theme : " . json_encode($measures));
            arsort($measures);
            $orders[$theme] = $measures;
        }

        self::assertSame(self::ranking($orders['light']), self::ranking($orders['dark']), sprintf(
            'La hiérarchie des pastilles s’inverse entre les thèmes. Clair : %s. Sombre : %s.',
            json_encode(array_map(static fn(float $v): float => round($v, 2), $orders['light'])),
            json_encode(array_map(static fn(float $v): float => round($v, 2), $orders['dark'])),
        ));
    }

    /**
     * @param array<string, float> $measures
     *
     * @return list<string> the names, from the highest contrast to the lowest
     */
    private static function ranking(array $measures): array
    {
        arsort($measures);

        return array_keys($measures);
    }

    /** WCAG contrast of the colour a series is drawn with against the surface (opaque background) of its chart. */
    private function contrast(Client $client, string $chart, string $selector, string $property): float
    {
        $value = $client->executeScript(<<<'JS'
            const [chart, selector, property] = arguments;
            const card = document.querySelector('[data-chart="' + chart + '"]');
            const element = card.querySelector(selector);
            if (!element) { return -1; }
            const channels = (c) => c.match(/[\d.]+/g).slice(0, 3).map(Number);
            const lum = (c) => { const [r, g, b] = channels(c).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
            const [a, b] = [lum(getComputedStyle(element)[property]), lum(getComputedStyle(card).backgroundColor)].sort((x, y) => y - x);
            return (a + 0.05) / (b + 0.05);
            JS, [$chart, $selector, $property]);
        self::assertIsNumeric($value);
        self::assertGreaterThan(0, (float) $value, "Série introuvable : $chart $selector");

        return (float) $value;
    }

    private function borderContrast(Client $client, string $selector): float
    {
        $value = $client->executeScript(<<<'JS'
            const [selector] = arguments;
            const chip = document.querySelector(selector);
            if (!chip) { return -1; }
            const channels = (c) => c.match(/[\d.]+/g).slice(0, 3).map(Number);
            const lum = (c) => { const [r, g, b] = channels(c).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
            let behind = chip.parentElement;
            while (behind && /rgba\(.*, 0\)|transparent/.test(getComputedStyle(behind).backgroundColor)) { behind = behind.parentElement; }
            const [a, b] = [lum(getComputedStyle(chip).borderTopColor), lum(getComputedStyle(behind).backgroundColor)].sort((x, y) => y - x);
            return (a + 0.05) / (b + 0.05);
            JS, [$selector]);
        self::assertIsNumeric($value);
        self::assertGreaterThan(0, (float) $value, "Pastille introuvable : $selector");

        return (float) $value;
    }

    private function sheet(string $theme): Client
    {
        $client = $this->signedIn();
        $client->request('GET', '/projets/P001');
        $client->waitFor('[data-chart="staffing"] svg');
        $this->useTheme($client, $theme);

        return $client;
    }

    private function staffingPage(string $theme): Client
    {
        $client = $this->signedIn();
        $client->request('GET', '/staffing/P001');
        $client->waitFor('[data-person]');
        $this->useTheme($client, $theme);

        return $client;
    }

    private function useTheme(Client $client, string $theme): void
    {
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-theme-choice="' . $theme . '"]'))->click();
        $client->waitFor('html[data-theme="' . $theme . '"]');
    }

    private function signedIn(): Client
    {
        // Time is injected, never read from the clock: the server of the browser starts with this date.
        putenv('REFERENCE_DATE=' . self::REFERENCE_DATE);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = self::REFERENCE_DATE;
        $client = self::createPantherClient();
        // The browser is shared by the tests of the class: start each one signed out.
        $client->request('GET', '/connexion');
        $client->getWebDriver()->manage()->deleteAllCookies();
        $client->executeScript('window.localStorage.clear();');
        $client->request('GET', '/connexion');
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(self::MANAGER);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys($this->password);
        $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::ENTER);
        $client->wait()->until(static fn(): bool => str_contains($client->getCurrentURL(), '/accueil'));

        return $client;
    }

    private function connection(): Connection
    {
        $connection = self::getContainer()->get('doctrine')->getConnection();
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }
}
