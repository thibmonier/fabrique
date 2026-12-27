<?php

declare(strict_types=1);

namespace App\Tests\Panther;

use App\Acces\Domain\Role;
use App\Acces\Security\UserProvisioner;
use Doctrine\DBAL\Connection;
use Facebook\WebDriver\WebDriverDimension;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

/**
 * US-035: the composition of a screen, measured in a real browser.
 *
 * The screen tests of sprints 2 and 3 compare texts and contrasts; none of them looks at a
 * structure. Nothing would have caught the project sheet's six cards laid out four then two,
 * with a hole on the right of the second row and sixty pixels of void under every figure. These
 * tests pin the layout itself, so that a later story cannot quietly rebuild its own.
 */
#[Group('panther')]
final class LayoutCompositionTest extends PantherTestCase
{
    private const MANAGER = 'camille.roux@example.invalid';
    private const DEFAULT_DATE = '2031-03-05';
    private const REFERENCE_DATE = '2027-01-18';
    private const WIDE = 1440;
    private const NARROW = 390;
    /**
     * A card whose content fills less than this share of its height reads as unfinished. The
     * sheet measured 0.731 on 26/12/2026, because the grid stretches every card to the tallest of
     * its row while the content stays at the top. With `align-items: start` a card stops at its
     * content, so the measure lands near 1.
     */
    private const MINIMUM_FILL = 0.9;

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
        self::stopWebServer();
        putenv('REFERENCE_DATE=' . self::DEFAULT_DATE);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = self::DEFAULT_DATE;
        parent::tearDown();
    }

    /**
     * The row of indicators holds on one line, with no card left behind on a second.
     *
     * Measured by the top edge of each card, not by counting columns: a card that wraps gets a
     * different top, whatever the grid believes it is doing.
     */
    public function testTheRowOfIndicatorsHoldsOnASingleLine(): void
    {
        $client = $this->signedIn(self::WIDE);
        $client->request('GET', '/projets/P001');

        $tops = $this->boxes($client, '.figures [data-figure]', 'top');
        self::assertNotEmpty($tops, 'La fiche doit porter une rangée de cartes d’indicateur.');
        self::assertCount(
            1,
            array_unique(array_map(static fn(float $t): int => (int) round($t), $tops)),
            sprintf('Les %d cartes d’indicateur doivent tenir sur une seule rangée ; tops mesurés : %s.', count($tops), implode(', ', $tops)),
        );
    }

    /**
     * No card keeps a void under its content: the grid stretches a card to the tallest of its
     * row, and the content stays at the top. That is where the sheet's emptiness came from.
     */
    public function testNoIndicatorCardKeepsAVoidUnderItsContent(): void
    {
        $client = $this->signedIn(self::WIDE);
        $client->request('GET', '/projets/P001');

        $fills = $client->executeScript(<<<'JS'
            return [...document.querySelectorAll('.figures [data-figure]')].map(card => {
                const box = card.getBoundingClientRect();
                const kids = [...card.children].map(c => c.getBoundingClientRect());
                if (kids.length === 0 || box.height === 0) { return 1; }
                const bottom = Math.max(...kids.map(k => k.bottom));
                const style = getComputedStyle(card);
                const padding = parseFloat(style.paddingBottom) || 0;
                return (bottom - box.top + padding) / box.height;
            });
        JS);

        self::assertIsArray($fills);
        self::assertNotEmpty($fills);
        foreach ($fills as $index => $fill) {
            if (!is_numeric($fill)) {
                self::fail('Le remplissage mesuré n’est pas un nombre.');
            }
            self::assertGreaterThanOrEqual(
                self::MINIMUM_FILL,
                (float) $fill,
                sprintf('La carte %d ne remplit que %d %% de sa hauteur : elle se lit comme inachevée.', $index + 1, (int) round(100 * (float) $fill)),
            );
        }
    }

    /**
     * In a narrow window the regions follow one another on a single column, and nothing scrolls
     * sideways outside a table, which carries its own scroller.
     */
    public function testANarrowWindowStacksTheRegionsWithoutSidewaysScrolling(): void
    {
        $client = $this->signedIn(self::NARROW);
        $client->request('GET', '/projets/P001');

        $lefts = $this->boxes($client, '.figures [data-figure]', 'left');
        self::assertNotEmpty($lefts);
        self::assertCount(
            1,
            array_unique(array_map(static fn(float $l): int => (int) round($l), $lefts)),
            'En écran étroit, les cartes se suivent sur une seule colonne.',
        );

        $overflow = $client->executeScript('return document.documentElement.scrollWidth - document.documentElement.clientWidth;');
        if (!is_numeric($overflow)) {
            self::fail('Le débordement mesuré n’est pas un nombre.');
        }
        self::assertLessThanOrEqual(1, (int) $overflow, 'Aucun défilement horizontal hors tableau.');
    }

    /**
     * A row that would hold a single indicator does not stretch it across the whole width: a lone
     * figure spread over 1160 pixels reads as a mistake, not as an emphasis.
     */
    public function testALoneIndicatorDoesNotStretchAcrossTheWholeWidth(): void
    {
        $client = $this->signedIn(self::WIDE);
        $client->request('GET', '/projets/P001');

        $widths = $this->boxes($client, '.figures [data-figure]', 'width');
        $row = $this->boxes($client, '.figures', 'width');
        self::assertNotEmpty($widths);
        self::assertCount(1, $row, 'La rangée d’indicateurs doit être un conteneur nommé.');

        foreach ($widths as $width) {
            self::assertLessThan(
                $row[0] * 0.9,
                $width,
                'Une carte d’indicateur ne s’étire jamais sur toute la largeur de sa rangée.',
            );
        }
    }

    /**
     * The sheet is one Live Component: its root div wraps every section, so it is `main`'s only
     * child and `main`'s gap has nothing to space. Measured on 27/12/2026, the sections touched at
     * 0 px where docs/04 asks for `--gap-cards`. The other tests of this class measure cards inside
     * a row; none of them looked between the rows, which is why the audit found it and not the CI.
     */
    public function testTheSectionsOfAScreenAreSpacedByTheGridGap(): void
    {
        $client = $this->signedIn(self::WIDE);
        $client->request('GET', '/projets/P001');
        $client->waitFor('.figures [data-figure]');

        $rowGap = $client->executeScript(
            'return parseFloat(getComputedStyle(document.querySelector("main")).rowGap) || 0;',
        );
        if (!is_numeric($rowGap)) {
            self::fail('the row gap of main did not come back as a number');
        }
        $expected = (float) $rowGap;
        self::assertGreaterThan(0.0, $expected, 'main declares a row gap');

        /** @var list<array{name: string, top: float, bottom: float}> $sections */
        $sections = $client->executeScript(<<<'JS'
            const main = document.querySelector('main');
            // A Live Component inserts one root div between main and the sections it holds: flatten it,
            // so the measure follows what the reader sees and not the component boundary.
            const sections = [...main.children].flatMap(
                (el) => (el.hasAttribute('data-live-name-value') || el.hasAttribute('data-live-id') ? [...el.children] : [el])
            );
            return sections
                .map((el) => ({ el, box: el.getBoundingClientRect() }))
                .filter(({ box }) => box.height > 0)
                .map(({ el, box }) => ({
                    name: el.tagName.toLowerCase() + (el.className ? '.' + String(el.className).trim().split(/\s+/).join('.') : ''),
                    top: box.top,
                    bottom: box.bottom,
                }));
            JS);

        self::assertGreaterThan(2, count($sections), 'the sheet shows several sections');

        $tight = [];
        for ($i = 1, $n = count($sections); $i < $n; ++$i) {
            $gap = $sections[$i]['top'] - $sections[$i - 1]['bottom'];
            if ($gap < $expected - 1.0) {
                $tight[] = sprintf('%s → %s : %.1f px', $sections[$i - 1]['name'], $sections[$i]['name'], $gap);
            }
        }

        self::assertSame([], $tight, sprintf('every section is spaced by at least %.0f px, but: %s', $expected, implode(' | ', $tight)));
    }

    /**
     * US-023, scenario "Deux colonnes inegales": the alerts take about two thirds of the width
     * and the weekly actions about one third. Nothing measured it until the closure of sprint 4,
     * although the story carried it as an acceptance criterion: this class only ever looked at
     * the project sheet.
     */
    public function testTheHomeLaysTheAlertsOnTwoThirdsAndTheActionsOnOneThird(): void
    {
        $client = $this->signedIn(self::WIDE);
        $client->waitFor('[data-region="alertes"]');

        $alerts = $this->boxes($client, '[data-region="alertes"]', 'width');
        $actions = $this->boxes($client, '[data-region="a-faire"]', 'width');

        self::assertCount(1, $alerts, 'the home shows one alerts region');
        self::assertCount(1, $actions, 'the home shows one actions region');
        self::assertGreaterThan(0.0, $actions[0], 'the actions region has a width');

        $ratio = $alerts[0] / $actions[0];
        self::assertGreaterThan(
            1.8,
            $ratio,
            sprintf('the alerts take about twice the actions, but %.0f px against %.0f px is %.2f', $alerts[0], $actions[0], $ratio),
        );
        self::assertLessThan(
            2.2,
            $ratio,
            sprintf('the alerts take about twice the actions, but %.0f px against %.0f px is %.2f', $alerts[0], $actions[0], $ratio),
        );
    }

    /** @return list<float> */
    private function boxes(Client $client, string $selector, string $edge): array
    {
        $values = $client->executeScript(sprintf(
            'return [...document.querySelectorAll(%s)].map(e => e.getBoundingClientRect().%s);',
            json_encode($selector, JSON_THROW_ON_ERROR),
            $edge,
        ));
        self::assertIsArray($values);

        return array_map(
            static function (mixed $value): float {
                if (!is_numeric($value)) {
                    self::fail('Une mesure de géométrie n’est pas un nombre.');
                }

                return (float) $value;
            },
            array_values($values),
        );
    }

    private function signedIn(int $width): Client
    {
        putenv('REFERENCE_DATE=' . self::REFERENCE_DATE);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = self::REFERENCE_DATE;

        $client = self::createPantherClient();
        $client->manage()->window()->setSize(new WebDriverDimension($width, 1000));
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

    private function connection(): Connection
    {
        $connection = self::getContainer()->get('doctrine')->getConnection();
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }
}
