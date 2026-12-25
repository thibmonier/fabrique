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
 * US-007 / FR-020: the status pastille and its reasons on the project sheet, in a real browser:
 * readable in both themes, never carried by colour alone, reachable with the keyboard alone.
 */
#[Group('panther')]
final class ProjectStatusScreenTest extends PantherTestCase
{
    private const MANAGER = 'camille.roux@example.invalid';
    private const MINIMUM_CONTRAST = 4.5;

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

    /** @return iterable<string, array{string}> */
    public static function themes(): iterable
    {
        yield 'light' => ['light'];
        yield 'dark' => ['dark'];
    }

    #[DataProvider('themes')]
    public function testThePastilleIsReadableInBothThemesAndNamesTheStatusInWords(string $theme): void
    {
        $client = $this->sheet();
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-theme-choice="' . $theme . '"]'))->click();
        $client->waitFor('html[data-theme="' . $theme . '"]');

        $pill = $client->getWebDriver()->findElement(WebDriverBy::cssSelector('h1 [data-status]'));

        self::assertContains(trim($pill->getText()), ['Critique', 'À surveiller', 'Sous contrôle'], 'a word names the status');
        self::assertGreaterThanOrEqual(self::MINIMUM_CONTRAST, $this->contrast($client), "the pastille is too faint in the $theme theme");
        self::assertNotSame('none', $this->shapeOf($client), 'a shape accompanies the colour');
    }

    public function testEachReasonNamesTheCriterionThatTriggeredIt(): void
    {
        $client = $this->sheet();

        $reasons = $client->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-reasons] [data-criterion], [data-unknown] [data-criterion]'));

        self::assertNotEmpty($reasons);
        foreach ($reasons as $reason) {
            self::assertMatchesRegularExpression('/^(Critique|À surveiller|Non évaluable)\s+\S.* : /us', trim($reason->getText()), 'each reason starts with its status and names its criterion');
        }
    }

    public function testTheSheetIsCrossedWithTheKeyboardAloneAndEveryStopIsOutlined(): void
    {
        $client = $this->sheet();
        $stops = [];

        for ($i = 0; $i < 12; ++$i) {
            $client->getWebDriver()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
            $stops[] = $client->executeScript('const e = document.activeElement; const s = getComputedStyle(e); return [e.tagName + (e.getAttribute("href") ?? "") + (e.getAttribute("data-theme-choice") ?? ""), s.outlineStyle, s.outlineWidth].join("|");');
        }

        // Until the first key lands, the focus is still on the document itself: that is not a stop.
        $stops = array_values(array_filter($stops, static fn(mixed $stop): bool => \is_string($stop) && !str_starts_with($stop, 'BODY')));
        self::assertGreaterThan(3, count(array_unique($stops)), 'the keyboard moves through the page instead of getting stuck');
        foreach ($stops as $stop) {
            self::assertMatchesRegularExpression('/\|solid\|[1-9]/', $stop, "a keyboard stop draws no outline: $stop");
        }
    }

    private function sheet(): Client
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
        $client->request('GET', '/projets/P001');
        $client->waitFor('h1 [data-status]');

        return $client;
    }

    /** WCAG contrast ratio between the text of the pastille and its background. */
    private function contrast(Client $client): float
    {
        $ratio = $client->executeScript(<<<'JS'
            const e = document.querySelector('h1 [data-status]');
            const s = getComputedStyle(e);
            const rgb = (c) => c.match(/[\d.]+/g).slice(0, 3).map(Number);
            const lum = (c) => { const [r, g, b] = rgb(c).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
            const [a, b] = [lum(s.color), lum(s.backgroundColor)].sort((x, y) => y - x);
            return (a + 0.05) / (b + 0.05);
            JS);
        self::assertIsNumeric($ratio);

        return (float) $ratio;
    }

    private function shapeOf(Client $client): string
    {
        $shape = $client->executeScript('const s = getComputedStyle(document.querySelector("h1 [data-status]"), "::before"); return s.clipPath !== "none" ? s.clipPath : (s.borderRadius !== "0px" ? "round" : "none");');

        return \is_string($shape) ? $shape : 'none';
    }

    private function connection(): Connection
    {
        $connection = self::getContainer()->get('doctrine')->getConnection();
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }
}
