<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Testing\Diagnostic;

use LogicException;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use TypeError;

/**
 * Tests the integration between fake diagnostics
 * and the diagnostic runner.
 */
final class FakeDiagnosticIntegrationTest extends TestCase
{
    /**
     * Verifies that diagnostic instances maintain independent
     * inspection counters across multiple runner executions.
     */
    public function testIsolatesInspectionCountsBetweenInstances(): void
    {
        $runner = new DiagnosticRunner();

        $result = DiagnosticResult::success(
            code: 'weather.configuration.valid',
            message: 'Weather configuration is valid.',
        );

        $first = FakeDiagnostic::withResults($result);
        $second = FakeDiagnostic::withResults($result);
        $third = FakeDiagnostic::empty();

        $this->assertSame(0, $first->inspectionCount());
        $this->assertSame(0, $second->inspectionCount());
        $this->assertSame(0, $third->inspectionCount());

        $firstReport = $runner->run([$first, $second]);

        $this->assertSame([$result, $result], $firstReport->results);
        $this->assertSame(1, $first->inspectionCount());
        $this->assertSame(1, $second->inspectionCount());
        $this->assertSame(0, $third->inspectionCount());

        $secondReport = $runner->run([$first]);

        $this->assertSame([$result], $secondReport->results);
        $this->assertSame(2, $first->inspectionCount());
        $this->assertSame(1, $second->inspectionCount());
        $this->assertSame(0, $third->inspectionCount());
    }

    /**
     * Verifies that the runner propagates the original throwable
     * and stops executing subsequent diagnostics.
     */
    #[DataProvider('diagnosticFailureProvider')]
    public function testStopsExecutionWhenDiagnosticFails(
        Throwable $exception,
    ): void {
        $runner = new DiagnosticRunner();

        $first = FakeDiagnostic::withResults(
            DiagnosticResult::success(
                code: 'weather.configuration.valid',
                message: 'Weather configuration is valid.',
            ),
        );

        $failing = FakeDiagnostic::failing($exception);

        $last = FakeDiagnostic::withResults(
            DiagnosticResult::warning(
                code: 'weather.cache.expired',
                message: 'Weather cache has expired.',
            ),
        );

        try {
            $runner->run([$first, $failing, $last]);
        } catch (Throwable $caught) {
            $this->assertSame($exception, $caught);
            $this->assertSame(1, $first->inspectionCount());
            $this->assertSame(1, $failing->inspectionCount());
            $this->assertSame(0, $last->inspectionCount());

            return;
        }

        $this->fail('The runner did not propagate the diagnostic failure.');
    }

    /**
     * Verifies that the runner remains reusable after a failed
     * execution without retaining previously collected results.
     */
    #[DataProvider('diagnosticFailureProvider')]
    public function testRemainsReusableAfterFailure(
        Throwable $exception,
    ): void {
        $runner = new DiagnosticRunner();

        $initialResult = DiagnosticResult::warning(
            code: 'weather.cache.expired',
            message: 'Weather cache has expired.',
        );

        $recoveryResult = DiagnosticResult::success(
            code: 'weather.configuration.valid',
            message: 'Weather configuration is valid.',
        );

        $first = FakeDiagnostic::withResults($initialResult);
        $failing = FakeDiagnostic::failing($exception);
        $recovery = FakeDiagnostic::withResults($recoveryResult);

        $caught = null;

        try {
            $runner->run([$first, $failing]);
        } catch (Throwable $failure) {
            $caught = $failure;
        }

        $this->assertSame($exception, $caught);
        $this->assertSame(1, $first->inspectionCount());
        $this->assertSame(1, $failing->inspectionCount());
        $this->assertSame(0, $recovery->inspectionCount());

        $report = $runner->run([$recovery]);

        $this->assertSame([$recoveryResult], $report->results);
        $this->assertSame(1, $recovery->inspectionCount());
    }

    /**
     * Provides throwable instances that must interrupt
     * diagnostic execution.
     *
     * @return iterable<string, array{Throwable}>
     */
    public static function diagnosticFailureProvider(): iterable
    {
        yield 'runtime exception' => [
            new RuntimeException(
                'Weather service is unavailable.',
            ),
        ];

        yield 'logic exception' => [
            new LogicException(
                'Weather diagnostic is incorrectly configured.',
            ),
        ];

        yield 'type error' => [
            new TypeError(
                'Weather service returned an unexpected type.',
            ),
        ];

        yield 'exception with previous exception' => [
            new RuntimeException(
                message: 'Weather inspection failed.',
                previous: new LogicException(
                    'Weather service initialization failed.',
                ),
            ),
        ];
    }
}
