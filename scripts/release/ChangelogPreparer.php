<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Release;

use DateTimeImmutable;
use NomadRelay\Monorepo\Release\Exception\InvalidChangelogException;

/** Prepare a dated release in memory without reformatting existing Markdown. */
final readonly class ChangelogPreparer
{
    /** Share the reader's heading rules, including fenced example handling. */
    public function __construct(private ChangelogReader $reader = new ChangelogReader())
    {
    }

    /**
     * Replace the only pending heading, preserving all other bytes.
     *
     * @throws InvalidChangelogException For invalid history, notes or target.
     */
    public function prepare(string $contents, ReleaseVersion $version, DateTimeImmutable $date): string
    {
        $history = $this->reader->releases($contents);
        $line = $this->pendingLine($contents, array_key_first($history));

        foreach ($history as $number => $published) {
            if ($published->value === $version->value) {
                throw new InvalidChangelogException(sprintf(
                    'Release version "%s" already exists in changelog at line %d.',
                    $version->value,
                    $number
                ));
            }
        }

        $latest = reset($history);
        if ($latest && !$version->isNewerThan($latest)) {
            throw new InvalidChangelogException(sprintf(
                'Target version "%s" must be newer than "%s".',
                $version->value,
                $latest->value
            ));
        }

        // Captured delimiters retain mixed line endings and the final newline.
        $parts = preg_split('/(\r\n|\r|\n)/', $contents, flags: PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            throw new InvalidChangelogException('Unable to split changelog lines.');
        }

        $parts[2 * ($line - 1)] = sprintf('## %s - %s', $version->value, $date->format('Y-m-d'));

        return implode('', $parts);
    }

    /** Locate one pending section with visible notes before the first release. */
    private function pendingLine(string $contents, ?int $firstRelease): int
    {
        $pending = null;
        $inside = false;
        $hasNotes = false;

        foreach ($this->reader->visibleLines($contents) as $index => $line) {
            $number = $index + 1;

            if ($this->reader->isUnreleasedHeading($line)) {
                if ($pending !== null) {
                    throw new InvalidChangelogException(
                        "Duplicate Unreleased section at line $number. First declared at line $pending."
                    );
                }

                $pending = $number;
                $inside = true;
                continue;
            }

            if (preg_match('/^#{1,2}(?:[ \t]|$)/', $line)) {
                $inside = false;
            }

            if ($inside && trim($line) !== '' && !preg_match('/^#{3,6}(?:[ \t]|$)/', $line)) {
                $hasNotes = true;
            }
        }

        if ($pending === null) {
            throw new InvalidChangelogException('Missing Unreleased section in changelog.');
        }

        if ($firstRelease !== null && $pending > $firstRelease) {
            throw new InvalidChangelogException(
                "Unreleased section at line $pending must precede the first release at line $firstRelease."
            );
        }

        if (!$hasNotes) {
            throw new InvalidChangelogException("Empty Unreleased section in changelog at line $pending.");
        }

        return $pending;
    }
}
