<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Release;

use RuntimeException;

/** Edit only the current-version references owned by the selected package. */
final class DocumentationUpdater
{
    /**
     * Return literal before/after pairs keyed by package-relative document.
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
        $rules = [
            'README.md' => $install,
            'docs/getting-started.md' => $install,
            'docs/installation.md' => $install + [
                "Check that Composer lists `v$old`." => "Check that Composer lists `v$new`.",
            ],
            'docs/troubleshooting.md' => $install,
            'docs/public-api.md' => [
                "`v$old`. A branch name" => "`v$new`. A branch name",
            ],
        ];

        // Introduction notes belong to the release that added this API only.
        if ($new === '0.1.0-alpha.6') {
            $rules['docs/public-api.md']['## Application configuration'] =
                "## Application configuration\n\nAvailable since `v$new`.";
            $rules['docs/architecture/configuration.md'] = [
                '# Application configuration' =>
                    "# Application configuration\n\nThese APIs are available starting with Core `v$new`.",
            ];
        }

        return $rules;
    }

    /**
     * Reject stale or ambiguous references before any document is written.
     *
     * @param array<string, string> $pairs
     */
    public function update(string $path, string $contents, array $pairs): string
    {
        foreach ($pairs as $before => $after) {
            $offset = strpos($contents, $before);
            if ($offset === false || substr_count($contents, $before) !== 1) {
                throw new RuntimeException("Expected exactly one reference in $path matching $before");
            }

            $end = $offset + strlen($before);
            if (str_starts_with($before, '#')) {
                $break = substr($contents, $end, 2);
                if (
                    ($offset > 0 && !str_contains("\r\n", $contents[$offset - 1]))
                    || !preg_match('/\A(\r\n|\n|\r)/', $break, $match)
                ) {
                    throw new RuntimeException("Unexpected heading in $path.");
                }
                $after = str_replace("\n", $match[1], $after);
            } elseif (
                str_starts_with($before, 'composer require ')
                && isset($contents[$end]) && !str_contains("\r\n`", $contents[$end])
            ) {
                throw new RuntimeException("Unexpected installation version in $path.");
            }

            $contents = substr_replace($contents, $after, $offset, strlen($before));
        }

        return $contents;
    }
}
