<?php

declare(strict_types=1);

namespace App\Tests\Veille;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * US-002, NFR-026: the version watch analysis, checked on frozen reports.
 *
 * Runs the real script as a subprocess on JSON files: no network, no clock, nothing that can
 * make the verdict drift from one week to the next.
 */
final class AnalyseTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../fixtures/veille/';

    /** @return array{exit:int,stdout:string,stderr:string} */
    private function analyse(string $input, string ...$options): array
    {
        $process = new Process([PHP_BINARY, __DIR__ . '/../../Tools/veille/analyse.php', ...$options]);
        $process->setInput($input);
        $process->run();

        return ['exit' => (int) $process->getExitCode(), 'stdout' => $process->getOutput(), 'stderr' => $process->getErrorOutput()];
    }

    /** @return array<string,array<array-key,mixed>> items keyed by name, in report order */
    private function items(string $fixture): array
    {
        $result = $this->analyse((string) file_get_contents(self::FIXTURES . $fixture), '--format=json');
        self::assertSame(0, $result['exit'], $result['stderr']);
        $decoded = json_decode($result['stdout'], true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $items = [];
        foreach ((array) $decoded['elements'] as $item) {
            self::assertIsArray($item);
            self::assertIsString($item['nom']);
            $items[$item['nom']] = $item;
        }

        return $items;
    }

    public function testCriticalAdvisoryComesFirstWhateverTheVersionGap(): void
    {
        $names = array_keys($this->items('releve-avec-retards.json'));

        self::assertSame('exemple/correctif-securite', $names[0], 'a patch bump with a critical advisory outranks every major bump');
        self::assertSame('exemple-front', $names[1], 'a lower-severity advisory still outranks updates without advisory');
    }

    public function testCriticalityIsExplicitOnTheAdvisoryItem(): void
    {
        $item = $this->items('releve-avec-retards.json')['exemple/correctif-securite'];

        self::assertSame('critique', $item['criticite']);
        self::assertSame('securite', $item['groupe']);
        self::assertIsArray($item['avis']);
        self::assertIsArray($item['avis'][0]);
        self::assertSame('CVE-2027-0001', $item['avis'][0]['id']);
    }

    public function testMajorBumpWithoutPhp86IsFlaggedAndNotOfferedImmediately(): void
    {
        $item = $this->items('releve-avec-retards.json')['exemple/majeure-incompatible'];

        self::assertSame('incompatible', $item['compatibilite_php']);
        self::assertFalse($item['mise_a_jour_immediate']);
        self::assertSame('majeures', $item['groupe']);
        self::assertSame('élevé', $item['rupture']);
    }

    public function testMajorBumpAnnouncingPhp86IsSplitFromCorrectiveUpdates(): void
    {
        $items = $this->items('releve-avec-retards.json');

        self::assertSame('compatible', $items['exemple/majeure-compatible']['compatibilite_php']);
        self::assertSame('majeures', $items['exemple/majeure-compatible']['groupe']);
        self::assertSame('correctives', $items['exemple/mineure']['groupe']);
        self::assertTrue($items['exemple/mineure']['mise_a_jour_immediate']);
    }

    public function testUnknownPhpRequirementIsNeverPresumedCompatibleForAMajorBump(): void
    {
        $items = $this->items('releve-avec-retards.json');

        self::assertSame('inconnue', $items['exemple/exigence-illisible']['compatibilite_php']);
        self::assertTrue($items['exemple/exigence-illisible']['mise_a_jour_immediate'], 'a patch bump is not blocked by a missing requirement');
    }

    public function testDeclaredConstraintThatExcludesTheNewReleaseIsReported(): void
    {
        $items = $this->items('releve-avec-retards.json');

        self::assertTrue($items['exemple/majeure-compatible']['contrainte_a_modifier']);
        self::assertFalse($items['exemple/mineure']['contrainte_a_modifier']);
    }

    public function testNewerDockerImageTagIsDetected(): void
    {
        $item = $this->items('releve-avec-retards.json')['exemple/image'];

        self::assertSame('1.14.3-php8.6.1-trixie', $item['disponible']);
        self::assertSame('correctives', $item['groupe']);
    }

    public function testMarkdownIsOneDocumentWithEverythingTheIssueNeeds(): void
    {
        $result = $this->analyse((string) file_get_contents(self::FIXTURES . 'releve-avec-retards.json'));

        self::assertSame(0, $result['exit']);
        self::assertStringContainsString('## Avis de sécurité', $result['stdout']);
        self::assertStringContainsString('**critique**', $result['stdout']);
        self::assertStringContainsString('Incompatible avec PHP 8.6', $result['stdout']);
        self::assertLessThan(strpos($result['stdout'], '## Montées majeures'), strpos($result['stdout'], '## Avis de sécurité'));
    }

    public function testAFailedStepIsReportedAsNotCheckedRatherThanSilentlyDropped(): void
    {
        $result = $this->analyse((string) file_get_contents(self::FIXTURES . 'releve-avec-retards.json'));

        self::assertStringContainsString('Non vérifié : hub', $result['stdout']);
        self::assertStringContainsString('Paquet abandonné : exemple/ancienne', $result['stdout']);
    }

    /** @return iterable<string,array{string}> */
    public static function emptyReports(): iterable
    {
        yield 'everything up to date' => ['releve-a-jour.json'];
        yield 'bare object' => ['releve-vide.json'];
    }

    #[DataProvider('emptyReports')]
    public function testAnEmptyReportDoesNotFailAndOpensNothing(string $fixture): void
    {
        $result = $this->analyse((string) file_get_contents(self::FIXTURES . $fixture));

        self::assertSame(0, $result['exit'], $result['stderr']);
        self::assertSame('', $result['stdout'], 'no output means no issue is opened');
        self::assertStringContainsString('Rien à signaler', $result['stderr']);
    }

    public function testAnEmptyReportStillProducesAnEmptyJsonDocument(): void
    {
        self::assertSame([], $this->items('releve-vide.json'));
    }

    #[DataProvider('brokenInputs')]
    public function testAFailedCollectorIsLoudNotSilentlyEmpty(string $input): void
    {
        $result = $this->analyse($input);

        self::assertSame(1, $result['exit']);
        self::assertSame('', $result['stdout']);
        self::assertStringContainsString('Relevé', $result['stderr']);
    }

    /** @return iterable<string,array{string}> */
    public static function brokenInputs(): iterable
    {
        yield 'zero bytes' => [''];
        yield 'not json' => ['composer: command not found'];
        yield 'not an object' => ['"ok"'];
    }
}
