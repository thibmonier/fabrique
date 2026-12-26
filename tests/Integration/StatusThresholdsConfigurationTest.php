<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Kernel;
use App\Pilotage\Computed;
use App\Pilotage\MarginTerms;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\ProjectStatusCalculator;
use App\Pilotage\Ratio;
use App\Pilotage\Status;
use App\Pilotage\StatusFacts;
use App\Pilotage\StatusThresholds;
use App\Tests\Pilotage\ReferenceResults;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * US-007 / NFR-011: the thresholds are parameters. Two kernels read the same configuration, one
 * with a parameter changed, and the same project gets two statuses.
 */
final class StatusThresholdsConfigurationTest extends TestCase
{
    public function testNfr011TheConfiguredThresholdsAreTheOnesOfTheSpecification(): void
    {
        $thresholds = $this->thresholdsOf(new ThresholdsKernel('test', true, []));

        self::assertEquals(ReferenceResults::thresholds(), $thresholds);
    }

    public function testNfr011ChangingAThresholdInTheConfigurationChangesTheStatus(): void
    {
        $indicators = $this->indicatorsDrifting('0.07');

        $configured = $this->statusUnder(new ThresholdsKernel('test', true, []), $indicators);
        $stricter = $this->statusUnder(new ThresholdsKernel('test', true, ['derive' => ['orange' => 2, 'rouge' => 6]]), $indicators);

        self::assertSame(Status::Orange, $configured);
        self::assertSame(Status::Red, $stricter);
    }

    private function statusUnder(ThresholdsKernel $kernel, ProjectIndicators $indicators): Status
    {
        $today = new \DateTimeImmutable('2027-01-18');

        return (new ProjectStatusCalculator($this->thresholdsOf($kernel)))->calculate($indicators, new StatusFacts($today, [], $today, $today, null))->status;
    }

    private function thresholdsOf(ThresholdsKernel $kernel): StatusThresholds
    {
        $kernel->boot();
        try {
            return $kernel->getContainer()->get(StatusThresholds::class);
        } finally {
            $kernel->shutdown();
        }
    }

    private function indicatorsDrifting(string $fraction): ProjectIndicators
    {
        $zero = new Computed(Ratio::fromInt(0));
        $margin = new Computed(Ratio::fromDecimal('0.3'));

        return new ProjectIndicators('T001', Ratio::fromInt(10), Ratio::fromInt(10), $zero, new Computed(Ratio::fromDecimal($fraction)), $zero, $zero, $margin, $margin, $zero, 0, new Computed(Ratio::fromInt(100)), new MarginTerms($zero, Ratio::fromInt(0), $zero, $zero, $zero, $zero));
    }
}

/** The application kernel, with the thresholds parameter replaced before the container is compiled, and the service made public to read it. */
final class ThresholdsKernel extends Kernel
{
    /** @param array<string, array{orange: int, rouge: int}> $overrides */
    public function __construct(string $environment, bool $debug, private readonly array $overrides)
    {
        parent::__construct($environment, $debug);
    }

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $overrides = $this->overrides;
        $container->addCompilerPass(new class ($overrides) implements CompilerPassInterface {
            /** @param array<string, array{orange: int, rouge: int}> $overrides */
            public function __construct(private readonly array $overrides) {}

            public function process(ContainerBuilder $container): void
            {
                $container->setParameter('pilotage.status_thresholds', array_replace($container->getParameter('pilotage.status_thresholds'), $this->overrides));
                $container->getDefinition(StatusThresholds::class)->setPublic(true);
            }
        });
    }

    public function getCacheDir(): string
    {
        // One cache per override: the compiled container would otherwise be shared by both configurations.
        return parent::getCacheDir() . '/thresholds-' . md5(serialize($this->overrides));
    }
}
