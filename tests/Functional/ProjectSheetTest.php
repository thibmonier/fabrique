<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * TASK-036, US-010 / PRJ-02, INT-02, NFR-005, NFR-018: login, project list, project sheet, for both
 * profiles; then the refusals, the "not computable" states, the freshness and the keyboard markup.
 *
 * shortcut: drives the HTTP kernel with BrowserKit, as LoginTest does: no JavaScript, no rendering,
 * no real keyboard and no pixel comparison with the mock-ups. Add Symfony Panther, and a Chrome in
 * the image, to cover those; until then focus order and labels are checked by reading the markup.
 */
final class ProjectSheetTest extends AccesWebTestCase
{
    public function testPrj02ProjectManagerReachesTheSheetOfTheirProjectFromTheirList(): void
    {
        $this->logInThroughTheForm(self::MANAGER_C01);

        $crawler = $this->client->click($this->client->getCrawler()->selectLink('Portail adhérents')->link());

        self::assertRouteSame('app_project');
        self::assertSelectorTextContains('h1', 'Portail adhérents');
        self::assertSame('360 j', trim($crawler->filter('[data-figure="atterrissage"] [data-figure-value]')->text()));
    }

    public function testPrj02DirectorReachesTheSheetOfAnyProjectFromTheirList(): void
    {
        $this->logInThroughTheForm(self::DIRECTOR);

        $crawler = $this->client->click($this->client->getCrawler()->selectLink('Portail adhérents')->link());

        self::assertRouteSame('app_project');
        self::assertStringContainsString('214 consommés', $crawler->filter('[data-figure="atterrissage"] .figure-hint')->text());
    }

    public function testNfr005AnotherManagersProjectIsAPlain404ThatDoesNotRevealIt(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', '/projets/P005');
        $hidden = (string) $this->client->getResponse()->getContent();
        $this->client->request('GET', '/projets/P999');
        $unknown = (string) $this->client->getResponse()->getContent();

        self::assertResponseStatusCodeSame(404);
        // The CSP nonce is new on every request by design: blanked out, so the comparison stays
        // about what the page says and not about what makes each response unique.
        self::assertSame(self::withoutNonces($unknown), self::withoutNonces($hidden), 'a hidden project and an unknown one are indistinguishable');
        self::assertStringNotContainsString('Mutuelle', $hidden);
        self::assertStringNotContainsString('360', $hidden);
    }

    public function testNfr018AnUnknownProjectShowsAnExplicitAbsencePage(): void
    {
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', '/projets/P999');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Erreur 404');
        self::assertSelectorTextContains('[role=alert]', 'introuvable');
        self::assertSelectorExists('a[href="/accueil"]');
    }

    public function testNfr005AnonymousVisitorIsSentToTheLoginForm(): void
    {
        $this->client->request('GET', '/projets/P001');

        self::assertResponseRedirects('/connexion');
    }

    public function testInt02TheDateOfTheLastImportIsVisible(): void
    {
        $this->withImports([['type' => 'projets', 'at' => '2027-01-15 06:00:00'], ['type' => 'temps', 'at' => '2027-01-18 06:00:00']], function (): void {
            $this->loginAs(self::MANAGER_C01);
            $this->client->request('GET', '/projets/P001');

            self::assertSelectorTextContains('[data-freshness]', 'Dernier import : 18/01/2027 à 06:00');
        });
    }

    public function testInt02WithoutAnyImportTheSheetSaysSoInsteadOfHidingIt(): void
    {
        $this->withImports([], function (): void {
            $this->loginAs(self::MANAGER_C01);
            $this->client->request('GET', '/projets/P001');

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('[data-freshness]', 'Aucun import enregistré');
        });
    }

    public function testNfr018AProjectWithoutRemainingWorkShowsTheReasonAsARequestNotAZero(): void
    {
        $this->withProject('T911', '30', null, function (): void {
            $crawler = $this->open('T911');

            self::assertSame('—', trim($crawler->filter('[data-figure="atterrissage"] [data-figure-value]')->text()), 'sans reste à faire, l’atterrissage ne se calcule pas');
            self::assertStringContainsString('aucun reste à faire saisi', $crawler->filter('[data-figure="atterrissage"]')->text());
            self::assertStringContainsString('Saisir le reste à faire du projet.', $crawler->filter('[data-notices]')->text());
            self::assertSelectorTextContains('h1', 'À surveiller');
        });
    }

    public function testNfr018AProjectWithoutSoldDaysAsksForTheCorrectionAndKeepsTheOtherFigures(): void
    {
        $this->withProject('T912', null, '10', function (): void {
            $crawler = $this->open('T912');

            // Sans jours vendus, la sous-ligne s'arrête : jamais "pour 0 vendus".
            self::assertStringNotContainsString('vendus', $crawler->filter('[data-figure="atterrissage"] .figure-hint')->text());
            self::assertSame('10 j', trim($crawler->filter('[data-figure="atterrissage"] [data-figure-value]')->text()));
            self::assertStringContainsString('Corriger les jours vendus du projet.', $crawler->filter('[data-notices]')->text());
        });
    }

    public function testNfr018AProjectWithNoTimeEnteredIsNotFlaggedAndExplainsWhyMarginsAreMissing(): void
    {
        $this->withProject('T913', '30', '10', function (): void {
            $crawler = $this->open('T913');

            self::assertStringContainsString('0 consommés', $crawler->filter('[data-figure="atterrissage"] .figure-hint')->text());
            self::assertStringContainsString('aucun temps saisi', $crawler->filter('[data-notices]')->text());
            self::assertStringNotContainsString('À surveiller', $crawler->filter('h1')->text());
        });
    }

    public function testNfr018ACompleteProjectHasNoNoticeBlock(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/projets/P001');

        self::assertSelectorNotExists('[data-notices]');
    }

    public function testUs010TheSheetIsKeyboardUsableAndLabelled(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $crawler = $this->client->request('GET', '/projets/P001');

        self::assertCount(1, $crawler->filter('h1'));
        self::assertCount(0, $crawler->filter('[tabindex]:not([tabindex="-1"])'), 'No positive tabindex: the order of the page is the order of the keyboard');
        self::assertCount(1, $crawler->filter('a.skip[href="#contenu"]'));
        self::assertCount(1, $crawler->filter('main#contenu'));
        self::assertSelectorExists('[role="group"][aria-label="Thème"] [data-theme-choice]');
        self::assertSelectorExists('html[data-theme]');
        foreach ($crawler->filter('section[aria-labelledby]')->each(static fn(Crawler $n): string => (string) $n->attr('aria-labelledby')) as $headingId) {
            self::assertCount(1, $crawler->filter('#' . $headingId), 'every labelled region points to a heading');
        }
        // Never a canvas or a bitmap. An SVG is either decorative (aria-hidden: the navigation icons) or one
        // of the two charts of US-036, which are never an image alone: a role and a label that states the finding.
        self::assertCount(0, $crawler->filter('canvas, img'), 'charts are written by the server in SVG');
        self::assertCount(0, $crawler->filter('svg:not([aria-hidden="true"]):not([role="img"][aria-label])'), 'every chart is labelled');
        self::assertCount(0, $crawler->filter('[style]'), 'colours and sizes come from theme.css and app.css only');
    }

    private function logInThroughTheForm(string $email): void
    {
        $crawler = $this->client->request('GET', '/connexion');
        $this->client->submit($crawler->selectButton('Se connecter')->form(['_username' => $email, '_password' => $this->password]));
        $this->client->followRedirect();
    }

    private function open(string $id): Crawler
    {
        $this->loginAs(self::MANAGER_C01);
        $crawler = $this->client->request('GET', '/projets/' . $id);
        self::assertResponseStatusCodeSame(200);

        return $crawler;
    }

    /** @param list<array{type: string, at: string}> $imports */
    private function withImports(array $imports, \Closure $assertions): void
    {
        $db = $this->connection();
        $db->executeStatement('TRUNCATE imports CASCADE');
        foreach ($imports as $import) {
            $db->insert('imports', ['type' => $import['type'], 'file_name' => $import['type'] . '.csv', 'imported_at' => $import['at'], 'author_id' => 'U09', 'lines_read' => 1, 'lines_created' => 1, 'lines_updated' => 0, 'lines_rejected' => 0, 'seen_keys' => '[]']);
        }
        try {
            $assertions();
        } finally {
            $db->executeStatement('TRUNCATE imports CASCADE');
        }
    }

    /** The fixture guard reloads the dataset when a project is left behind, so always clean up. */
    private function withProject(string $id, ?string $soldDays, ?string $remaining, \Closure $assertions): void
    {
        $db = $this->connection();
        $db->insert('projets', ['id' => $id, 'nom' => 'Projet de test', 'client' => 'Client de test', 'type' => 'Forfait', 'chef_de_projet_id' => 'C01', 'jours_vendus' => $soldDays, 'montant_contrat' => '10000', 'statut' => 'actif', 'prochain_jalon' => 'Livraison', 'date_jalon' => '2027-03-01']);
        if (null !== $remaining) {
            $db->insert('reste_a_faire', ['projet_id' => $id, 'lot' => 'Global', 'date_saisie' => '2027-01-11', 'jours' => $remaining, 'auteur_id' => 'C01']);
        }
        try {
            $assertions();
        } finally {
            $db->delete('reste_a_faire', ['projet_id' => $id]);
            $db->delete('projets', ['id' => $id]);
        }
    }

    private static function withoutNonces(string $html): string
    {
        return (string) preg_replace('/ nonce="[^"]*"/', '', $html);
    }
}
