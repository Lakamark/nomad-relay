<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Release;

use InvalidArgumentException;
use NomadRelay\Monorepo\Release\Exception\InvalidChangelogException;

/**
 * Reads and validates release information from Markdown changelogs.
 *
 * Changelog contents are supplied directly to keep release
 * discovery independent of filesystem operations.
 *
 * Published releases are expected in descending version order.
 */
final readonly class ChangelogReader
{
    /**
     * Match an exact second-level Unreleased heading.
     */
    private const string UNRELEASED_HEADING_PATTERN =
        '/\A##[ \t]+Unreleased[ \t]*\z/';

    /**
     * Identify second-level headings that appear to describe
     * a release, including common malformed version formats.
     */
    private const string RELEASE_CANDIDATE_PATTERN =
        '/\A##[ \t]+(?:[vV]?[0-9]|\[[vV]?[0-9]|\*\*[vV]?[0-9])/';

    /**
     * Extract a version and an optional publication date.
     *
     * Version and date validation are performed separately.
     */
    private const string RELEASE_HEADING_PATTERN =
        '/\A##[ \t]+(?<version>[^ \t]+)'
        . '(?:[ \t]+-[ \t]+(?<date>[^ \t]+))?'
        . '[ \t]*\z/';

    /**
     * Match a publication date using the YYYY-MM-DD format.
     */
    private const string RELEASE_DATE_PATTERN =
        '/\A(?<year>[0-9]{4})-(?<month>[0-9]{2})-(?<day>[0-9]{2})\z/';

    /**
     * Match the opening delimiter of a fenced Markdown code block.
     *
     * Support backticks and tildes with optional language information
     * and up to three leading spaces.
     */
    private const string FENCE_OPEN =
        '/\A {0,3}(?<marker>`{3,}|~{3,})(?<info>.*)\z/';

    /**
     * Match a potential closing delimiter of a Markdown code block.
     *
     * Only horizontal whitespace may follow the closing delimiter.
     */
    private const string FENCE_CLOSE =
        '/\A {0,3}(?<marker>`{3,}|~{3,})[ \t]*\z/';


    /**
     * Return the latest published version in the changelog.
     *
     * All recognized release headings are validated before
     * returning the result, including historical releases.
     *
     * Release versions must be unique and appear in strictly
     * descending version order.
     *
     * Return null when no release heading exists.
     *
     * @throws InvalidChangelogException If a release heading is invalid,
     *     duplicated or incorrectly ordered.
     */
    public function latestVersion(string $contents): ?ReleaseVersion
    {
        $releases = $this->releases($contents);

        return reset($releases) ?: null;
    }

    /**
     * Validate the entire history and index releases by one-based source line.
     *
     * @return array<int, ReleaseVersion>
     * @throws InvalidChangelogException If the history is invalid.
     */
    public function releases(string $contents): array
    {
        $releases = [];
        $previous = null;

        /** @var array<string, int> $seenVersions */
        $seenVersions = [];

        foreach ($this->visibleLines($contents) as $index => $line) {
            if (preg_match(self::RELEASE_CANDIDATE_PATTERN, $line) !== 1) {
                continue;
            }

            $lineNumber = $index + 1;

            $version = $this->parseReleaseHeading(
                $line,
                $lineNumber
            );

            if (isset($seenVersions[$version->value])) {
                throw InvalidChangelogException::duplicateVersion(
                    $version->value,
                    $seenVersions[$version->value],
                    $lineNumber
                );
            }

            if ($previous !== null && !$previous->isNewerThan($version)) {
                throw InvalidChangelogException::invalidVersionOrder(
                    $version->value,
                    $lineNumber,
                    $previous->value,
                    $seenVersions[$previous->value]
                );
            }

            $seenVersions[$version->value] = $lineNumber;

            $releases[$lineNumber] = $version;
            $previous = $version;
        }

        return $releases;
    }

    /**
     * Determine whether the changelog contains an Unreleased section
     * outside fenced Markdown code blocks.
     *
     * An empty section is considered present.
     */
    public function hasUnreleasedSection(string $contents): bool
    {
        foreach ($this->visibleLines($contents) as $line) {
            if ($this->isUnreleasedHeading($line)) {
                return true;
            }
        }

        return false;
    }

    /** Match the pending heading on a single visible line. */
    public function isUnreleasedHeading(string $line): bool
    {
        return preg_match(self::UNRELEASED_HEADING_PATTERN, $line) === 1;
    }

    /**
     * Split the changelog into individual lines while preserving
     * their original positions.
     *
     * @return list<string>
     */
    private function lines(string $contents): array
    {
        $normalized = str_replace(
            ["\r\n", "\r"],
            "\n",
            $contents
        );

        return explode("\n", $normalized);
    }

    /**
     * Extract and validate a published release heading.
     *
     * @throws InvalidChangelogException If the heading structure,
     *     version or publication date is invalid.
     */
    private function parseReleaseHeading(
        string $line,
        int $lineNumber,
    ): ReleaseVersion {
        if (preg_match(self::RELEASE_HEADING_PATTERN, $line, $matches) !== 1) {
            throw InvalidChangelogException::invalidHeading($lineNumber);
        }

        $value = $matches['version'];

        if (str_starts_with($value, '[') || str_starts_with($value, '**')) {
            throw InvalidChangelogException::invalidHeading($lineNumber);
        }

        try {
            $version = ReleaseVersion::fromString($value);
        } catch (InvalidArgumentException $exception) {
            throw InvalidChangelogException::invalidVersion(
                $lineNumber,
                $exception
            );
        }

        if (isset($matches['date'])) {
            $this->validateReleaseDate(
                $matches['date'],
                $lineNumber
            );
        }

        return $version;
    }

    /**
     * Validate the publication date format and ensure that
     * the date exists in the Gregorian calendar.
     *
     * @throws InvalidChangelogException If the date is invalid.
     */
    private function validateReleaseDate(
        string $value,
        int $lineNumber,
    ): void {
        if (preg_match(self::RELEASE_DATE_PATTERN, $value, $matches) !== 1) {
            throw InvalidChangelogException::invalidDate($lineNumber);
        }

        $valid = checkdate(
            (int) $matches['month'],
            (int) $matches['day'],
            (int) $matches['year']
        );

        if (!$valid) {
            throw InvalidChangelogException::invalidDate($lineNumber);
        }
    }

    /**
     * Yield changelog lines outside fenced Markdown code blocks.
     *
     * Original zero-based line indexes are preserved to ensure
     * accurate error reporting.
     *
     * A closing fence must use the same character as the opening
     * fence and contain at least as many delimiter characters.
     *
     * An unclosed fence consumes the remainder of the document.
     *
     * @return iterable<int, string>
     */
    public function visibleLines(string $contents): iterable
    {
        $fence = null;

        foreach ($this->lines($contents) as $index => $line) {
            if ($fence !== null) {
                if (
                    preg_match(self::FENCE_CLOSE, $line, $matches) === 1
                    && str_starts_with($matches['marker'], $fence)
                ) {
                    $fence = null;
                }

                continue;
            }

            if (
                preg_match(self::FENCE_OPEN, $line, $matches) === 1
                && (
                    $matches['marker'][0] !== '`'
                    || !str_contains($matches['info'], '`')
                )
            ) {
                $fence = $matches['marker'];

                continue;
            }

            yield $index => $line;
        }
    }
}
