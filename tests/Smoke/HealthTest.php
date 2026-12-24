<?php

declare(strict_types=1);

namespace App\Tests\Smoke;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * US-001 / NFR-019: the application starts and exposes the configured reference date.
 */
final class HealthTest extends WebTestCase
{
    public function testHealthPageRespondsInFrench(): void
    {
        $client = static::createClient();
        $client->request('GET', '/sante');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[role=status]', 'opérationnelle');
    }

    public function testReferenceDateComesFromConfigurationNotFromCode(): void
    {
        // phpunit.xml.dist sets REFERENCE_DATE=2031-03-05, which differs from the 2027-01-18 default:
        // a date hard-coded anywhere makes this fail.
        $client = static::createClient();
        $client->request('GET', '/sante');

        self::assertSelectorTextContains('time', '5 mars 2031');
        self::assertSelectorExists('time[datetime="2031-03-05"]');
    }

    public function testApiPlatformEntrypointIsExposed(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api');

        self::assertResponseIsSuccessful();
    }
}
