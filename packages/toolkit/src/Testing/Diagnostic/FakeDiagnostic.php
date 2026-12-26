<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Testing\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use Throwable;

/**
 * Provides a configurable diagnostic for testing applications
 * without invoking real diagnostic services.
 */
final class FakeDiagnostic implements DiagnosticInterface
{
    /**
     * Number of inspection attempts, including failed inspections.
     */
    private int $inspectionCount = 0;

    /**
     * Creates a fake diagnostic with predefined results
     * or a configured execution failure.
     *
     * @param list<DiagnosticResult> $results
     * @param Throwable|null $exception Failure to propagate during inspection.
     */
    private function __construct(
        private readonly array $results,
        private readonly ?Throwable $exception = null,
    ) {
    }

    /**
     * Creates a diagnostic returning the supplied results
     * in their original order.
     */
    public static function withResults(
        DiagnosticResult ...$results,
    ): self {
        return new self(array_values($results));
    }

    /**
     * Creates a silent diagnostic that produces no results.
     */
    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * Creates a diagnostic that throws the supplied throwable
     * during inspection.
     */
    public static function failing(Throwable $exception): self
    {
        return new self(
            results: [],
            exception: $exception,
        );
    }

    /**
     * Returns the total number of inspection attempts,
     * including inspections that raised a throwable.
     */
    public function inspectionCount(): int
    {
        return $this->inspectionCount;
    }

    /**
     * Records the inspection attempt and returns the configured
     * results or propagates the original throwable instance.
     *
     * @return list<DiagnosticResult>
     *
     * @throws Throwable When an execution failure is configured.
     */
    public function inspect(): iterable
    {
        $this->inspectionCount++;

        if ($this->exception !== null) {
            throw $this->exception;
        }

        return $this->results;
    }
}
