<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-035, TASK-106 / DES-02: a page title states a fact, with its figure when there is one, as the
 * mock-ups validated on 24/12/2026 do. A card laid on a table keeps a descriptive title.
 */
final class PageHeadlineTest extends AccesWebTestCase
{
    private string|false $previousReferenceDate = false;

    protected function setUp(): void
    {
        // phpunit.xml.dist moves the reference date to 2031 on purpose; the dataset starts on
        // 2027-01-18, and a title states figures of the horizon that date opens.
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
    }

    protected function tearDown(): void
    {
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        parent::tearDown();
    }

    /** @return iterable<string, array{string, string}> */
    public static function headlines(): iterable
    {
        yield 'liste des projets' => ['/projets', '/^(\d+ alertes? sur vos \d+ projets|Aucune alerte sur vos \d+ projets|Aucun projet à suivre)$/u'];
        yield 'staffing' => ['/staffing', '/^(Il manque [\d  ,]+ j de staffing sur \d+ semaines|Aucun besoin non couvert sur \d+ semaines|Aucune semaine à couvrir)$/u'];
        yield 'échéancier' => ['/echeancier', '/^(\d+ échéances? en retard|Aucune échéance en retard|Aucune échéance à suivre)$/u'];
    }

    #[DataProvider('headlines')]
    public function testThePageTitleStatesAFact(string $path, string $shape): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', $path);

        self::assertResponseIsSuccessful();
        $title = trim($crawler->filter('h1')->text());
        self::assertMatchesRegularExpression($shape, $title, sprintf('Le titre de %s doit énoncer un constat ; il dit « %s ».', $path, $title));
    }

    public function testACardLaidOnATableKeepsADescriptiveTitle(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets');

        self::assertMatchesRegularExpression(
            '/^(Mes projets|Tous les projets) \(\d+\)$/u',
            trim($crawler->filter('#mes-projets')->text()),
            'un titre de carte posée sur un tableau reste descriptif (docs/04, 26/12/2026)',
        );
    }

    public function testTheFigureOfATitleIsTheOneTheOracleExpects(): void
    {
        // data/resultats_attendus.json: the uncovered need belongs to the portfolio, not to one
        // project, because a person serves several. 5 + 3 + ... over the eight weeks.
        /** @var array{staffing: array{huit_semaines: array{totaux: array<string, array<string, array{non_couvert: float}>>}}} $oracle */
        $oracle = json_decode((string) file_get_contents(\dirname(__DIR__, 2) . '/data/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        $perWeek = $oracle['staffing']['huit_semaines']['totaux']['chef_C01'];
        $expected = array_sum(array_map(static fn(array $w): float => (float) $w['non_couvert'], array_values($perWeek)));
        $this->loginAs(self::MANAGER_C01);

        $title = trim($this->client->request('GET', '/staffing')->filter('h1')->text());

        self::assertResponseIsSuccessful();
        self::assertGreaterThan(0.0, $expected, 'l’oracle attend bien des besoins non couverts');
        self::assertStringContainsString('Il manque', $title, sprintf('le titre dit « %s »', $title));
        self::assertStringContainsString(
            rtrim(rtrim(number_format($expected, 1, ',', "\u{202F}"), '0'), ','),
            $title,
            'le chiffre du titre est celui que l’oracle attend',
        );
    }
}
