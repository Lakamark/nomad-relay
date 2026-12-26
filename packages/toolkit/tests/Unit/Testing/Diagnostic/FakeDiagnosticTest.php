<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Testing\Diagnostic;

use InvalidArgumentException;
use LogicException;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use TypeError;

/**
 * Tests the behavior of the reusable fake diagnostic.
 */
#[CoversClass(FakeDiagnostic::class)]
final class FakeDiagnosticTest extends TestCase
{
    /**
     * Verifies that an empty diagnostic completes its inspection
     * without producing any diagnostic results.
     */
    public function testReturnsNoResultsForEmptyDiagnostic(): void
    {
        $diagnostic = FakeDiagnostic::empty();

        $this->assertSame(
            [],
            iterator_to_array($diagnostic->inspect(), false),
        );
    }

    /**
     * Verifies that the fake diagnostic returns the configured
     * results in their original order.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('diagnosticResultsProvider')]
    public function testReturnsConfiguredResults(array $results): void
    {
        $diagnostic = FakeDiagnostic::withResults(...$results);

        $this->assertSame(
            $results,
            iterator_to_array($diagnostic->inspect(), false),
        );
    }

    /**
     * Verifies that diagnostic instances maintain independent
     * inspection counters even when sharing the same result.
     */
    public function testIsolatesInspectionCountsBetweenInstances(): void
    {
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

        $first->inspect();
        $first->inspect();

        $this->assertSame(2, $first->inspectionCount());
        $this->assertSame(0, $second->inspectionCount());
        $this->assertSame(0, $third->inspectionCount());

        $second->inspect();

        $this->assertSame(2, $first->inspectionCount());
        $this->assertSame(1, $second->inspectionCount());
        $this->assertSame(0, $third->inspectionCount());
    }

    /**
     * Verifies that a failing diagnostic propagates the exact
     * throwable instance supplied during configuration.
     */
    #[DataProvider('diagnosticFailureProvider')]
    public function testPropagatesOriginalThrowable(
        Throwable $exception,
    ): void {
        $diagnostic = FakeDiagnostic::failing($exception);

        try {
            iterator_to_array($diagnostic->inspect(), false);
        } catch (Throwable $caught) {
            $this->assertSame($exception, $caught);

            return;
        }

        $this->fail('The diagnostic did not propagate the supplied throwable.');
    }

    /**
     * Verifies that the inspection counter starts at zero
     * and includes both successful and failed inspections.
     */
    #[DataProvider('inspectionCountProvider')]
    public function testTracksInspectionCount(
        FakeDiagnostic $diagnostic,
        ?Throwable $expectedException,
    ): void {
        $this->assertSame(0, $diagnostic->inspectionCount());

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $caught = null;

            try {
                iterator_to_array($diagnostic->inspect(), false);
            } catch (Throwable $exception) {
                $caught = $exception;
            }

            $this->assertSame($expectedException, $caught);
            $this->assertSame($attempt, $diagnostic->inspectionCount());
        }
    }

    /**
     * Verifies that repeated inspections preserve the original
     * diagnostic results, their instances and their order.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('diagnosticResultsProvider')]
    public function testPreservesResultsAcrossRepeatedInspections(
        array $results,
    ): void {
        $diagnostic = FakeDiagnostic::withResults(...$results);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->assertSame(
                $results,
                iterator_to_array($diagnostic->inspect(), false),
            );
        }

        $this->assertSame(3, $diagnostic->inspectionCount());
    }

    /**
     * Provides individual and combined diagnostic results.
     *
     * @return iterable<string, array{list<DiagnosticResult>}>
     */
    public static function diagnosticResultsProvider(): iterable
    {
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

        yield 'single successful result' => [
            [$success],
        ];

        yield 'single warning result' => [
            [$warning],
        ];

        yield 'single error result' => [
            [$error],
        ];

        yield 'multiple results' => [
            [$success, $warning, $error],
        ];

        yield 'repeated result instances' => [
            [$warning, $error, $warning],
        ];
    }

    /**
     * Provides different throwable instances to simulate
     * diagnostic execution failures.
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
                'Weather diagnostic cannot be executed.',
            ),
        ];

        yield 'invalid argument exception' => [
            new InvalidArgumentException(
                'Weather configuration is invalid.',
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

    /**
     * Provides diagnostic configurations for verifying
     * inspection counting across repeated executions.
     *
     * @return iterable<string, array{FakeDiagnostic, Throwable|null}>
     */
    public static function inspectionCountProvider(): iterable
    {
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

        $exception = new RuntimeException(
            'Weather inspection failed.',
        );

        yield 'single result' => [
            FakeDiagnostic::withResults($success),
            null,
        ];

        yield 'multiple results' => [
            FakeDiagnostic::withResults($success, $warning, $error),
            null,
        ];

        yield 'silent diagnostic' => [
            FakeDiagnostic::empty(),
            null,
        ];

        yield 'failing diagnostic' => [
            FakeDiagnostic::failing($exception),
            $exception,
        ];
    }
}
