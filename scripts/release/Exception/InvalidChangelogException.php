<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Release\Exception;

use RuntimeException;
use Throwable;

/**
 * Reports invalid release information encountered while
 * reading a Markdown changelog.
 *
 * Each exception identifies the affected line to help
 * maintainers correct the changelog before publication.
 */
final class InvalidChangelogException extends RuntimeException
{
    /**
     * Report a release version that does not follow
     * the supported version conventions.
     */
    public static function invalidVersion(
        int $lineNumber,
        ?Throwable $previous = null,
    ): self {
        return new self(
            sprintf(
                'Invalid release version in changelog at line %d.',
                $lineNumber
            ),
            previous: $previous,
        );
    }

    /**
     * Report a malformed or impossible publication date.
     */
    public static function invalidDate(int $lineNumber): self
    {
        return new self(
            sprintf(
                'Invalid release date in changelog at line %d. Expected YYYY-MM-DD.',
                $lineNumber
            )
        );
    }

    /**
     * Report a release heading with an unsupported structure.
     */
    public static function invalidHeading(int $lineNumber): self
    {
        return new self(
            sprintf(
                'Invalid release heading in changelog at line %d.',
                $lineNumber
            )
        );
    }

    /**
     * Report a duplicate release version and identify both
     * its original declaration and duplicate occurrence.
     *
     * @param string $version Duplicate release version.
     * @param int $firstLine Original declaration line.
     * @param int $duplicateLine Duplicate declaration line.
     */
    public static function duplicateVersion(
        string $version,
        int $firstLine,
        int $duplicateLine,
    ): self {
        return new self(
            sprintf(
                'Duplicate release version "%s" at line %d. First declared at line %d.',
                $version,
                $duplicateLine,
                $firstLine
            )
        );
    }

    /**
     * Report a release version that violates the expected
     * descending publication order.
     *
     * @param string $version Release version encountered.
     * @param int $lineNumber Current release heading line.
     * @param string $previousVersion Previously encountered version.
     * @param int $previousLine Previous release heading line.
     */
    public static function invalidVersionOrder(
        string $version,
        int $lineNumber,
        string $previousVersion,
        int $previousLine,
    ): self {
        return new self(
            sprintf(
                'Release version "%s" at line %d must be older than "%s" at line %d.',
                $version,
                $lineNumber,
                $previousVersion,
                $previousLine
            )
        );
    }
}
