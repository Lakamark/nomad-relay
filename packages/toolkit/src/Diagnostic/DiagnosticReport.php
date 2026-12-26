<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Diagnostic;

use Countable;
use IteratorAggregate;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Toolkit\Exception\Diagnostic\InvalidDiagnosticResultCollectionException;
use NomadRelay\Toolkit\Exception\Diagnostic\InvalidDiagnosticResultException;
use Traversable;

/**
 * Represents an immutable collection of diagnostic results.
 *
 * @implements IteratorAggregate<int, DiagnosticResult>
 */
final readonly class DiagnosticReport implements Countable, IteratorAggregate
{
    /**
     * Collected diagnostic results in their original order.
     *
     * @var list<DiagnosticResult>
     */
    public array $results;

    /**
     * Creates an immutable report containing the supplied results.
     *
     * @param list<DiagnosticResult> $results Collected diagnostic results.
     *
     * @throws InvalidDiagnosticResultCollectionException When the collection is not a list.
     * @throws InvalidDiagnosticResultException When a result is invalid.
     */
    public function __construct(array $results)
    {
        $this->validateResultCollection($results);

        $this->results = $this->copyResults($results);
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

    /**
     * Validates that the supplied collection uses consecutive
     * integer keys starting at zero.
     *
     * @param array<array-key, mixed> $results
     *
     * @throws InvalidDiagnosticResultCollectionException When the collection is not a list.
     */
    private function validateResultCollection(array $results): void
    {
        if (!array_is_list($results)) {
            throw new InvalidDiagnosticResultCollectionException(
                'Diagnostic results must be provided as a zero-based sequential list.',
            );
        }
    }

    /**
     * Validates diagnostic results and detaches external PHP references
     * while preserving result instances, order and duplicates.
     *
     * @param array<array-key, mixed> $results
     *
     * @return list<DiagnosticResult>
     *
     * @throws InvalidDiagnosticResultException When a result is invalid.
     */
    private function copyResults(array $results): array
    {
        $copy = [];

        foreach ($results as $result) {
            if (!$result instanceof DiagnosticResult) {
                throw new InvalidDiagnosticResultException(
                    sprintf(
                        'Expected a DiagnosticResult at index %d, received %s.',
                        count($copy),
                        get_debug_type($result),
                    ),
                );
            }

            $copy[] = $result;
        }

        return $copy;
    }
}
