<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/** US-001: the fictional dataset defaults to 18 January 2027, set in configuration. */
final class DefaultReferenceDateTest extends TestCase
{
    public function testServicesConfigurationDefaultsToTheFictionalDatasetDate(): void
    {
        $config = Yaml::parseFile(dirname(__DIR__, 3) . '/config/services.yaml');

        self::assertIsArray($config);
        self::assertIsArray($config['parameters']);
        self::assertSame('2027-01-18', $config['parameters']['env(REFERENCE_DATE)']);
    }
}
