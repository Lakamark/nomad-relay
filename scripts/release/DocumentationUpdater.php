<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Release;

use RuntimeException;

/** Edit only the current-version references owned by the selected package. */
final class DocumentationUpdater
{
    private const string MARKERS = "@unreleased";

    /**
     * Map each document to mandatory references and an optional marker version.
     * First releases and Skeleton use only the changelog.
     *
     * @return array<string, array<string, string>>
     */
    public function replacements(string $package, ?ReleaseVersion $current, ReleaseVersion $target): array
    {
        if ($current === null || $package === 'skeleton') {
            return [];
        }

        $old = $current->value;
        $new = $target->value;

        if ($package === 'toolkit') {
            return ['README.md' => [
                "Toolkit `$old` is available on [Packagist]" => "Toolkit `$new` is available on [Packagist]",
                '"lakamark/nomad-relay-toolkit": "^' . $old . '"' => '"lakamark/nomad-relay-toolkit": "^' . $new . '"',
            ]];
        }

        if ($package !== 'core') {
            throw new RuntimeException("No documentation rules for $package.");
        }

        $command = "composer require lakamark/nomad-relay-core:";
        $install = [$command . $old => $command . $new];
        return [
            'README.md' => $install,
            'docs/getting-started.md' => $install,
            'docs/installation.md' => $install + [
                "Check that Composer lists `v$old`." => "Check that Composer lists `v$new`.",
            ],
            'docs/troubleshooting.md' => $install,
            'docs/architecture/configuration.md' => [self::MARKERS => $new],
            'docs/architecture/application-bridge.md' => [self::MARKERS => $new],
            'docs/public-api.md' => [
                self::MARKERS => $new,
                "`v$old`. A branch name" => "`v$new`. A branch name",
            ],
        ];
    }

    /**
     * Reject stale or ambiguous references before any document is written.
     *
     * @param array<string, string> $pairs
     */
    public function update(string $path, string $contents, array $pairs): string
    {
        $version = $pairs[self::MARKERS] ?? null;
        unset($pairs[self::MARKERS]);

        foreach ($pairs as $before => $after) {
            $offset = strpos($contents, $before);
            if ($offset === false || substr_count($contents, $before) !== 1) {
                throw new RuntimeException("Expected exactly one reference in $path matching $before");
            }

            $end = $offset + strlen($before);
            if (
                str_starts_with($before, 'composer require ')
                && isset($contents[$end]) && !str_contains("\r\n`", $contents[$end])
            ) {
                throw new RuntimeException("Unexpected installation version in $path.");
            }

            $contents = substr_replace($contents, $after, $offset, strlen($before));
        }

        return $version === null ? $contents : $this->publishMarkers($contents, $version);
    }

    /**
     * Publish explicit markers outside code fences, preserving the original line separators.
     * A final heading without a terminator inherits the previous line's separator.
     */
    private function publishMarkers(string $contents, string $version): string
    {
        $parts = preg_split('/(\r\n|\r|\n)/', $contents, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            throw new RuntimeException('Cannot split documentation lines.');
        }

        foreach ((new ChangelogReader())->visibleLines($contents) as $index => $line) {
            $offset = 2 * $index;
            if (preg_match('/\A((#{1,6})[ \t]+\S.*?) \(unreleased\)[ \t]*\z/', $line, $match) === 1) {
                $separator = $parts[$offset + 1] ?? $parts[$offset - 1] ?? "\n";
                $heading = $match[1];
                $note = $match[2] === '#'
                    ? "These APIs are available starting with Core `v$version`."
                    : "Available since `v$version`.";
                $parts[$offset] = $heading . $separator . $separator . $note;
            } elseif (preg_match('/\AThis feature is unreleased\.(?=[ \t]|\z)/', $line) === 1) {
                $parts[$offset] = "This feature is available starting with Core `v$version`."
                    . substr($line, strlen('This feature is unreleased.'));
            }
        }

        return implode('', $parts);
    }
}
