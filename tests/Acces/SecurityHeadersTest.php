<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use PHPUnit\Framework\Attributes\DataProvider;

/** TASK-029, rule 11: mandatory response headers on screens, API and errors alike. */
final class SecurityHeadersTest extends AccesWebTestCase
{
    /** @return iterable<string, array{string}> */
    public static function urls(): iterable
    {
        yield 'login form' => ['/connexion'];
        yield 'api refusal' => ['/api/projets'];
        yield 'health' => ['/sante'];
        // Symfony's debug error page strips the CSP by design (ErrorListener::removeCspHeader), so a
        // technical 404 is left out; our own refusal pages are covered through the redirect below.
        yield 'redirect to login' => ['/accueil'];
    }

    #[DataProvider('urls')]
    public function testMandatoryHeadersArePresent(string $url): void
    {
        $this->client->request('GET', $url);
        $headers = $this->client->getResponse()->headers;

        self::assertSame('nosniff', $headers->get('X-Content-Type-Options'));
        self::assertSame('DENY', $headers->get('X-Frame-Options'));
        self::assertStringContainsString('max-age=', (string) $headers->get('Strict-Transport-Security'));
        self::assertSame('no-referrer', $headers->get('Referrer-Policy'));
        self::assertSame('same-origin', $headers->get('Cross-Origin-Opener-Policy'));
        self::assertSame('require-corp', $headers->get('Cross-Origin-Embedder-Policy'));
        self::assertSame('same-origin', $headers->get('Cross-Origin-Resource-Policy'));
        self::assertStringContainsString('camera=()', (string) $headers->get('Permissions-Policy'));
        $csp = (string) $headers->get('Content-Security-Policy');
        self::assertStringContainsString("default-src 'none'", $csp);
        self::assertStringContainsString("frame-ancestors 'none'", $csp);
        self::assertStringNotContainsString('unsafe-inline', $csp);
    }

    public function testAuthenticatedDataIsNeverCached(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/projets');

        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
    }

    public function testLoginPageLoadsNoThirdPartyResource(): void
    {
        $crawler = $this->client->request('GET', '/connexion');
        $sources = array_merge(
            $crawler->filter('link[href]')->each(static fn($n): string => (string) $n->attr('href')),
            $crawler->filter('script[src]')->each(static fn($n): string => (string) $n->attr('src')),
        );

        foreach ($sources as $source) {
            self::assertStringStartsWith('/', $source);
        }
        self::assertCount(0, $crawler->filter('[style]'), 'Inline styles would be blocked by the CSP');
    }

    public function testScreensCarryANoncePerRequestInsteadOfAllowingInlineScript(): void
    {
        $this->client->request('GET', '/connexion');
        $first = $this->nonceOf((string) $this->client->getResponse()->headers->get('Content-Security-Policy'));
        $html = (string) $this->client->getResponse()->getContent();

        // AssetMapper writes the importmap as an inline script. A nonce lets that one script run
        // without opening the door to every inline script, which 'unsafe-inline' would do.
        self::assertNotNull($first);
        self::assertStringContainsString('nonce="' . $first . '"', $html);

        $this->client->request('GET', '/connexion');
        $second = $this->nonceOf((string) $this->client->getResponse()->headers->get('Content-Security-Policy'));

        self::assertNotSame($first, $second, 'A nonce reused across requests protects nothing.');
    }

    private function nonceOf(string $policy): ?string
    {
        return 1 === preg_match("/'nonce-([A-Za-z0-9+\\/=_-]+)'/", $policy, $match) ? $match[1] : null;
    }
}
