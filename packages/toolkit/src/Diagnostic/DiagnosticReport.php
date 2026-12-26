<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Diagnostic;

use Countable;
use IteratorAggregate;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use Traversable;

/**
 * Represents an immutable collection of diagnostic results.
 *
 * @implements IteratorAggregate<int, DiagnosticResult>
 */
final readonly class DiagnosticReport implements Countable, IteratorAggregate
{
    /**
     * Creates a report containing the collected diagnostic results.
     *
     * @param list<DiagnosticResult> $results Collected diagnostic results.
     */
    public function __construct(
        public array $results,
    ) {
    }

    /**
     * Determines whether the report contains no diagnostic results.
     *
     * An empty report does not imply a successful inspection.
     */
    public function isEmpty(): bool
    {
        return $this->results === [];
    }

    /**
     * Returns the total number of diagnostic results,
     * including repeated result instances.
     */
    public function count(): int
    {
        return count($this->results);
    }

    /**
     * Provides a fresh iterator over the diagnostic results
     * while preserving their original order and instances.
     *
     * @return Traversable<int, DiagnosticResult>
     */
    public function getIterator(): Traversable
    {
        yield from $this->results;
    }

    /**
     * Determines whether the report contains at least one
     * diagnostic result matching the specified severity.
     */
    public function hasSeverity(DiagnosticSeverity $severity): bool
    {
        foreach ($this->results as $result) {
            if ($result->severity === $severity) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determines whether the report contains at least one
     * diagnostic result with error severity.
     */
    public function hasErrors(): bool
    {
        return $this->hasSeverity(DiagnosticSeverity::Error);
    }

    /**
     * Determines whether the report contains at least one
     * diagnostic result with warning severity.
     */
    public function hasWarnings(): bool
    {
        return $this->hasSeverity(DiagnosticSeverity::Warning);
    }

    /**
     * Creates a new report containing only results matching
     * the specified severity.
     *
     * Preserves the original result instances, their order
     * and duplicates without modifying the current report.
     */
    public function filterBySeverity(DiagnosticSeverity $severity): self
    {
        $filtered = [];

        foreach ($this->results as $result) {
            if ($result->severity === $severity) {
                $filtered[] = $result;
            }
        }

        return new self($filtered);
    }
}
