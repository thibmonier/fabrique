<?php

declare(strict_types=1);

namespace App\Tests\Acces;

/**
 * US-008 / NFR-004, NFR-008, TASK-025: login, logout, idle expiry and brute-force protection, on
 * the API and on the login form.
 */
final class AuthenticationTest extends AccesWebTestCase
{
    public function testApiLoginReturnsTheProfileAndItsRights(): void
    {
        $this->apiLogin(self::MANAGER_C01);

        self::assertResponseStatusCodeSame(200);
        $body = $this->json();
        self::assertSame('U01', $body['id']);
        self::assertSame('chef_de_projet', $body['role']);
        self::assertSame('C01', $body['collaborateur_id']);
        self::assertSame(['projets_visibles' => 'les_siens', 'cout_journalier' => false, 'finances_entite' => false], $body['droits']);
    }

    public function testDirectorLoginAnnouncesFullRights(): void
    {
        $this->apiLogin(self::DIRECTOR);

        self::assertSame(['projets_visibles' => 'tous', 'cout_journalier' => true, 'finances_entite' => true], $this->json()['droits']);
    }

    public function testMeReturnsTheCurrentProfile(): void
    {
        $this->loginAs(self::MANAGER_C02);
        $this->client->request('GET', '/api/me');

        self::assertResponseIsSuccessful();
        self::assertSame('C02', $this->json()['collaborateur_id']);
    }

    public function testWrongPasswordAndUnknownAccountGetTheSameAnswer(): void
    {
        $this->apiLogin(self::MANAGER_C01, 'not-the-password-0123456789');
        $wrong = [$this->client->getResponse()->getStatusCode(), $this->json()];
        $this->apiLogin('nobody@example.invalid', 'not-the-password-0123456789');
        $unknown = [$this->client->getResponse()->getStatusCode(), $this->json()];

        self::assertSame([401, ['type' => '/erreurs/identifiants-invalides', 'title' => 'Identifiants invalides', 'status' => 401]], $wrong);
        self::assertSame($wrong, $unknown);
    }

    public function testAttemptsAreLimitedAndTheLimitAnswers429WithRetryAfter(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->apiLogin(self::MANAGER_C01, 'wrong-password-0123456789');
            self::assertResponseStatusCodeSame(401);
        }
        // Even the right password is refused once the limit is reached.
        $this->apiLogin(self::MANAGER_C01);

        self::assertResponseStatusCodeSame(429);
        self::assertSame('/erreurs/trop-de-tentatives', $this->json()['type']);
        self::assertGreaterThan(0, $this->json()['retry_after']);
    }

    public function testLogoutInvalidatesTheSessionOnTheServer(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $cookies = $this->client->getCookieJar()->all();
        $this->client->request('POST', '/api/logout');
        self::assertResponseStatusCodeSame(204);

        // Replay the cookie that was valid before the logout: the server must refuse it.
        $this->logoutClient();
        foreach ($cookies as $cookie) {
            $this->client->getCookieJar()->set($cookie);
        }
        $this->client->request('GET', '/api/me');

        self::assertResponseStatusCodeSame(401);
    }

    public function testSessionExpiresAfterIdleTimeAndActivityExtendsIt(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->clock->sleep(19 * 60);
        $this->client->request('GET', '/api/me');
        self::assertResponseIsSuccessful();

        // 19 min since the last request: still within the 20-minute limit, and that request renewed it.
        $this->clock->sleep(19 * 60);
        $this->client->request('GET', '/api/me');
        self::assertResponseIsSuccessful();

        $this->clock->sleep(21 * 60);
        $this->client->request('GET', '/api/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testExpiredScreenSessionGoesBackToTheLoginFormWithAnExplanation(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->clock->sleep(25 * 60);
        $this->client->request('GET', '/accueil');
        self::assertResponseRedirects('/connexion');

        $this->client->followRedirect();
        self::assertSelectorTextContains('[role=status]', 'session a expiré');
    }

    public function testLoginFormLogsInAndLandsOnTheProfileHome(): void
    {
        foreach ([[self::MANAGER_C01, 'Accueil du chef de projet'], [self::DIRECTOR, 'Accueil du directeur']] as [$email, $title]) {
            $this->logoutClient();
            $this->submitLoginForm($email, $this->password);
            self::assertResponseRedirects('/accueil');
            $this->client->followRedirect();
            self::assertSelectorTextContains('h1', $title);
        }
    }

    public function testLoginFormShowsAGenericErrorAndKeepsTheEmail(): void
    {
        $this->submitLoginForm(self::MANAGER_C01, 'wrong-password-0123456789');
        self::assertResponseRedirects('/connexion');
        $this->client->followRedirect();

        self::assertSelectorTextContains('[role=alert]', 'Identifiants invalides');
        self::assertSame(self::MANAGER_C01, $this->client->getCrawler()->filter('#email')->attr('value'));
        self::assertStringNotContainsString('wrong-password', (string) $this->client->getResponse()->getContent());
    }

    public function testLoginFormIsLimitedToo(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->submitLoginForm(self::MANAGER_C01, 'wrong-password-0123456789');
            $this->client->followRedirect();
        }

        self::assertSelectorTextContains('[role=alert]', 'Trop de tentatives');
    }

    public function testLoginFormRefusesAMissingCsrfToken(): void
    {
        $this->client->request('POST', '/connexion', ['_username' => self::MANAGER_C01, '_password' => $this->password]);
        $this->client->followRedirect();

        self::assertSelectorExists('[role=alert]');
        $this->client->request('GET', '/accueil');
        self::assertResponseRedirects('/connexion');
    }

    public function testLogoutFormEndsTheScreenSession(): void
    {
        $this->submitLoginForm(self::MANAGER_C01, $this->password);
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Se déconnecter')->form());
        self::assertResponseRedirects('/connexion');

        $this->client->request('GET', '/accueil');
        self::assertResponseRedirects('/connexion');
    }

    public function testJournalRecordsLoginsFailuresAndLogoutsWithoutSecrets(): void
    {
        $this->apiLogin(self::MANAGER_C01, 'wrong-password-0123456789');
        $this->apiLogin(self::MANAGER_C01);
        $this->client->request('POST', '/api/logout');

        $rows = $this->connection()->fetchAllAssociative('SELECT evenement, utilisateur_id, identifiant_empreinte, detail FROM journal_acces ORDER BY id');
        self::assertSame(['echec_connexion', 'connexion', 'deconnexion'], array_column($rows, 'evenement'));
        $dump = json_encode($rows, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('wrong-password', $dump);
        self::assertStringNotContainsString($this->password, $dump);
        self::assertStringNotContainsString('camille', $dump, 'No e-mail address in the journal');
        self::assertStringNotContainsString('PHPSESSID', $dump);
        self::assertIsString($rows[0]['identifiant_empreinte']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $rows[0]['identifiant_empreinte']);
    }

    public function testPasswordsAreStoredAsArgon2idHashesOnly(): void
    {
        $hashes = $this->connection()->fetchFirstColumn('SELECT mot_de_passe FROM utilisateurs');

        self::assertCount(3, $hashes);
        foreach ($hashes as $hash) {
            self::assertIsString($hash);
            self::assertStringStartsWith('$argon2id$', $hash);
            self::assertStringNotContainsString($this->password, $hash);
        }
    }

    public function testSessionCookieIsHttpOnlyAndSameSiteLax(): void
    {
        $this->apiLogin(self::MANAGER_C01);
        $cookie = $this->client->getResponse()->headers->getCookies()[0];

        self::assertTrue($cookie->isHttpOnly());
        self::assertSame('lax', $cookie->getSameSite());
    }

    private function submitLoginForm(string $email, string $password): void
    {
        $crawler = $this->client->request('GET', '/connexion');
        $this->client->submit($crawler->selectButton('Se connecter')->form(['_username' => $email, '_password' => $password]));
    }
}
