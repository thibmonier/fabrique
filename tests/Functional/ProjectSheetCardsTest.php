<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;

/**
 * US-035, écarts R3 du 26/12/2026: the four cards the sheet validated on 24/12/2026 opens with.
 *
 * The sheet ships six cards of raw figures — Vendu, Consommé, Reste à faire, Atterrissage, Marge
 * vendue, Marge à terminaison — where the validated mockup carries four that each answer a
 * question. The raw figures do not disappear: they move under the landing, which is where the
 * mockup puts them.
 */
final class ProjectSheetCardsTest extends AccesWebTestCase
{
    /** The order of `fiche-projet.html`, validated on 24/12/2026. */
    private const EXPECTED = ['atterrissage', 'marge_terminaison', 'facture', 'avancement'];

    public function testTheSheetOpensOnTheFourDecidedCards(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets/P001');

        self::assertResponseIsSuccessful();
        /** @var list<string> $keys */
        $keys = $crawler->filter('.figures [data-figure]')->extract(['data-figure']);
        self::assertSame(
            self::EXPECTED,
            $keys,
            sprintf('La fiche doit porter quatre cartes dans l’ordre validé ; elle en porte %d : %s.', count($keys), implode(', ', $keys)),
        );
    }

    public function testTheRawFiguresStayReadableUnderTheLanding(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets/P001');

        // "214 consommés + 146 restants, pour 320 vendus" — the mockup's own sub-line.
        $landing = $crawler->filter('[data-figure="atterrissage"]')->text();
        foreach (['214', '146', '320'] as $figure) {
            self::assertStringContainsString($figure, $landing, sprintf('Le chiffre %s ne doit pas disparaître de la fiche.', $figure));
        }
    }

    public function testTheInvoicedCardGivesItsShareOfTheContract(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets/P001');

        $invoiced = $crawler->filter('[data-figure="facture"]');
        self::assertCount(1, $invoiced, 'La fiche doit porter une carte du facturé.');
        $plain = str_replace(["\u{202F}", "\u{00A0}", "\u{2009}"], ' ', $invoiced->text());
        self::assertStringContainsString('204 800', $plain, 'La carte du facturé rapporte son montant au contrat.');
        self::assertStringContainsString('%', $invoiced->text(), 'La part du contrat est dite en pourcentage.');
    }

    public function testAnUncomputableProgressSaysSoWithoutAStatusColour(): void
    {
        // P004 has no remaining work in the fixture: neither its landing nor its progress computes.
        $this->loginAs(self::MANAGER_C01);
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("DELETE FROM reste_a_faire WHERE projet_id = 'P004'");

        $crawler = $this->client->request('GET', '/projets/P004');

        $progress = $crawler->filter('[data-figure="avancement"]');
        self::assertCount(1, $progress);
        self::assertStringNotContainsString('num-critical', (string) $progress->html());
        self::assertStringNotContainsString('num-warning', (string) $progress->html());
        self::assertMatchesRegularExpression(
            '/non calculable|sans reste à faire|reste à faire/iu',
            $progress->text(),
            'Une valeur non calculable dit son motif, elle ne se contente pas d’un tiret.',
        );
    }

    public function testTheFourCardsNeverLetADailyCostBeDerived(): void
    {
        // NFR-006: P004 runs on a single profile, so a cost total would give its daily rate away.
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets/P004');

        self::assertResponseIsSuccessful();
        self::assertCount(4, $crawler->filter('.figures [data-figure]'), 'Les quatre cartes restent affichées.');
        $cards = $crawler->filter('.figures')->text();
        self::assertStringNotContainsString('410', $cards, 'Le coût journalier de P004 ne doit être déductible d’aucune carte.');
    }

    protected function tearDown(): void
    {
        if ($this->connection()->isTransactionActive()) {
            $this->connection()->rollBack();
        }
        parent::tearDown();
    }
}
