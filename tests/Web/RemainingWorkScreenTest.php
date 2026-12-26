<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Acces\AccesWebTestCase;
use App\Tests\Acces\RestoresRemainingWork;
use App\Tests\Pilotage\ReferenceResults;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

/**
 * US-011 / TASK-083, TASK-084: the remaining-work form and the history on the project sheet. The
 * sheet is a Live Component: what is tested is what the browser's request receives. The figures
 * expected after a saving are those of data/resultats_attendus.json ("reste_a_faire").
 */
final class RemainingWorkScreenTest extends AccesWebTestCase
{
    use InteractsWithLiveComponents;
    use RestoresRemainingWork;

    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        $this->snapshotRemainingWork();
    }

    protected function tearDown(): void
    {
        $this->restoreRemainingWork();
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        parent::tearDown();
    }

    public function testTheSheetCarriesTheFormAndTheHistoryOfEveryLotWithAuthorAndDate(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $page = $this->client->request('GET', '/projets/P001');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $page->filter('form.remaining-form label[for="rf-lot"]'), 'the lot field has a label');
        self::assertCount(1, $page->filter('form.remaining-form label[for="rf-jours"]'), 'the days field has a label');
        $history = $page->filter('[data-lot="Recette"]');
        self::assertCount(2, $history->filter('[data-entry]'), 'both entries of the lot');
        self::assertStringContainsString('Camille Roux', $history->filter('[data-entry]')->first()->text(), 'a name, not an identifier');
        self::assertStringNotContainsString('C01', $history->text());
        self::assertSame(['18/01/2027', '11/01/2027'], $history->filter('[data-entry] td:first-child')->each(static fn(Crawler $c): string => trim($c->text())), 'newest first');
    }

    public function testSavingRecalculatesTheFiguresAndTheStatusInThePageWithoutReloading(): void
    {
        $expected = ReferenceResults::remainingWork('ajustement_du_directeur');
        $this->loginAs(self::DIRECTOR);
        $component = $this->createLiveComponent('ProjectSheetLive', ['projectId' => $expected->string('projet')], $this->client);
        self::assertSame($expected->string('sante_avant'), $this->crawl($component)->filter('h1 [data-status]')->attr('data-status'));

        $component->set('lot', $expected->string('lot'))->set('days', str_replace('.', ',', (string) $expected->float('jours')))->call('save');
        $page = $this->crawl($component);

        self::assertSame($expected->string('sante'), $page->filter('h1 [data-status]')->attr('data-status'), 'the status is recalculated');
        self::assertStringContainsString($expected->days('atterrissage') . ' j', $page->filter('[data-figure="atterrissage"] [data-figure-value]')->text(), 'the landing is recalculated');
        self::assertStringContainsString($expected->days('reste_a_faire') . ' restants', $page->filter('[data-figure="atterrissage"] .figure-hint')->text(), 'the remaining work is recalculated in the landing sub-line');
        self::assertStringContainsString(number_format($expected->float('marge_terminaison_pct'), 1, ',', ''), $page->filter('[data-figure="marge_terminaison"] [data-figure-value]')->text(), 'the completion margin is recalculated');
        self::assertCount(1, $page->filter('[data-saved]'), 'the user is told it is saved');
        $latest = $page->filter('[data-lot="' . $expected->string('lot') . '"] [data-entry]')->first();
        self::assertStringContainsString($expected->string('auteur_nom'), $latest->text());
        self::assertCount(1, $latest->filter('[data-adjustment]'), 'the director\'s entry is identified as an adjustment');
    }

    public function testANegativeValueShowsAFrenchMessageTiedToTheFieldAndKeepsThePreviousValue(): void
    {
        $refused = ReferenceResults::remainingWork('valeurs_refusees', 'negative');
        $this->loginAs(self::MANAGER_C01);
        $before = $this->connection()->fetchAllAssociative('SELECT * FROM reste_a_faire ORDER BY projet_id, lot, date_saisie');
        $component = $this->createLiveComponent('ProjectSheetLive', ['projectId' => 'P001'], $this->client);

        $component->set('lot', 'Recette')->set('days', $refused->string('saisie'))->call('save');
        $page = $this->crawl($component);

        self::assertSame($refused->string('message'), trim($page->filter('[data-error]')->text()));
        $field = $page->filter('#rf-jours');
        self::assertSame('true', $field->attr('aria-invalid'));
        $describedBy = (string) $field->attr('aria-describedby');
        self::assertCount(1, $page->filter('#' . $describedBy . '[data-error]'), 'the field points to its message, for a screen reader');
        self::assertSame($before, $this->connection()->fetchAllAssociative('SELECT * FROM reste_a_faire ORDER BY projet_id, lot, date_saisie'), 'nothing was written');
        self::assertCount(0, $page->filter('[data-saved]'));
    }

    public function testChoosingALotShowsWhatItAlreadyHoldsForToday(): void
    {
        $expected = ReferenceResults::remainingWork('conflit');
        $this->loginAs(self::DIRECTOR);
        $component = $this->createLiveComponent('ProjectSheetLive', ['projectId' => $expected->string('projet')], $this->client);

        $component->set('lot', $expected->string('lot'));
        $page = $this->crawl($component->refresh());

        self::assertStringContainsString($expected->days('valeur_en_base') . ' j', $page->filter('[data-expected]')->text());
    }

    public function testTwoWindowsOnTheSameLotAndDayTheSecondIsToldAndNothingIsOverwrittenInSilence(): void
    {
        $expected = ReferenceResults::remainingWork('conflit');
        $this->loginAs(self::DIRECTOR);
        // Both windows were opened on the lot when it held the value of the dataset, and both read it.
        $window = ['projectId' => $expected->string('projet'), 'lot' => $expected->string('lot'), 'expected' => $expected->decimal('valeur_en_base')];
        $first = $this->createLiveComponent('ProjectSheetLive', $window, $this->client);
        $second = $this->createLiveComponent('ProjectSheetLive', $window, $this->client);

        $first->set('days', $expected->decimal('premiere_saisie'))->call('save');
        $second->set('days', $expected->decimal('seconde_saisie'))->call('save');
        $page = $this->crawl($second);

        self::assertStringContainsString('rien n\'a été écrasé', $page->filter('[data-error]')->text());
        self::assertSame($expected->decimal('premiere_saisie'), $this->stored($expected->string('projet'), $expected->string('lot')), 'the first entry stands');
        // The second window now shows what is stored; saving again is a deliberate overwrite.
        self::assertStringContainsString($expected->days('premiere_saisie'), $page->filter('[data-expected]')->text());
        $second->call('save');
        self::assertSame($expected->decimal('seconde_saisie'), $this->stored($expected->string('projet'), $expected->string('lot')));
    }

    private function crawl(\Symfony\UX\LiveComponent\Test\TestLiveComponent $component): Crawler
    {
        return new Crawler($component->render()->toString());
    }

    private function stored(string $project, string $lot): string
    {
        return self::text($this->connection()->fetchOne('SELECT jours FROM reste_a_faire WHERE projet_id = ? AND lot = ? AND date_saisie = ?', [$project, $lot, ReferenceResults::date()]));
    }
}
