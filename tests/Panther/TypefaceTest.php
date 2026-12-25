<?php

declare(strict_types=1);

namespace App\Tests\Panther;

use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Panther\PantherTestCase;

/**
 * The typeface of the validated mockups, actually loaded (docs/04). It was named in theme.css but
 * nothing ever fetched it, so every machine without it installed fell back to a system font: the
 * kind of gap only a real browser can report.
 */
#[Group('panther')]
final class TypefaceTest extends PantherTestCase
{
    public function testTheMockupTypefaceIsLoadedAndUsed(): void
    {
        $client = self::createPantherClient();
        $client->request('GET', '/connexion');

        // Not document.fonts.check: it answers true for a family the browser has never heard of,
        // because the fallback will do. load() returns the faces that actually matched a rule.
        $faces = $client->executeScript(
            'return document.fonts.load(\'700 26px "Plus Jakarta Sans"\')'
            . '.then(faces => faces.map(f => f.status));',
        );
        self::assertSame(['loaded'], $faces, 'The typeface is declared but the browser never got the file.');

        $used = $client->executeScript('return getComputedStyle(document.querySelector("h1")).fontFamily;');
        self::assertIsString($used);
        self::assertStringStartsWith('"Plus Jakarta Sans"', $used);
    }

    public function testTheFileComesFromTheProjectAndNotFromAThirdParty(): void
    {
        $client = self::createPantherClient();
        $client->request('GET', '/connexion');

        // A font fetched from a third party hands every visitor's address to it, and makes the
        // demonstration depend on an outside service.
        $outside = $client->executeScript(
            'return [...document.querySelectorAll("link")].map(l => l.href)'
            . '.filter(h => !h.startsWith(window.location.origin));',
        );
        self::assertSame([], $outside);
    }
}
