<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Diagnostic;

use Generator;
use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\GeneratorDiagnostic;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests single-pass generators for diagnostics and their results.
 */
#[CoversClass(DiagnosticRunner::class)]
final class DiagnosticRunnerGeneratorTest extends TestCase
{
    /**
     * Verifies that the runner supports single-pass generators
     * for diagnostic collections and inspection results.
     */
    #[DataProvider('singlePassGeneratorProvider')]
    public function testSupportsSinglePassGenerators(
        bool $useDiagnosticGenerator,
        bool $useResultGenerator,
    ): void {
        $success = DiagnosticResult::success(
            code: 'weather.configuration.valid',
            message: 'Weather configuration is valid.',
        );

        $warning = DiagnosticResult::warning(
            code: 'weather.cache.expired',
            message: 'Weather cache has expired.',
        );

        $error = DiagnosticResult::error(
            code: 'weather.service.unavailable',
            message: 'Weather service is unavailable.',
        );

        $diagnostics = [
            $useResultGenerator
                ? new GeneratorDiagnostic(
                    $this->generateResults([$success, $warning]),
                )
                : FakeDiagnostic::withResults($success, $warning),

            $useResultGenerator
                ? new GeneratorDiagnostic(
                    $this->generateResults([$error]),
                )
                : FakeDiagnostic::withResults($error),
        ];

        $runner = new DiagnosticRunner();

        $report = $runner->run(
            $useDiagnosticGenerator
                ? $this->generateDiagnostics($diagnostics)
                : $diagnostics,
        );

        $this->assertCount(3, $report->results);

        $this->assertSame(
            [$success, $warning, $error],
            $report->results,
        );
    }

    /**
     * Provides combinations of single-pass diagnostic collections
     * and inspection results.
     *
     * @return iterable<string, array{bool, bool}>
     */
    public static function singlePassGeneratorProvider(): iterable
    {
        yield 'single-pass diagnostic collection' => [
            true,
            false,
        ];

        yield 'single-pass inspection results' => [
            false,
            true,
        ];

        yield 'single-pass diagnostics and inspection results' => [
            true,
            true,
        ];
    }

    /**
     * Produces a single-pass generator of diagnostics.
     *
     * @param list<DiagnosticInterface> $diagnostics
     *
     * @return Generator<int, DiagnosticInterface, mixed, void>
     */
    private function generateDiagnostics(array $diagnostics): Generator
    {
        yield from $diagnostics;
    }

    /**
     * Produces a single-pass generator of diagnostic results.
     *
     * @param list<DiagnosticResult> $results
     *
     * @return Generator<int, DiagnosticResult, mixed, void>
     */
    private function generateResults(array $results): Generator
    {
        yield from $results;
    }
}
