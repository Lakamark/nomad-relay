<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Release;

use DateTimeImmutable;
use RuntimeException;

/** Plan one package release and apply only the reviewed file contents. */
final readonly class ReleasePreparer
{
    /** Resolve package files from the monorepo root, independently of the working directory. */
    public function __construct(private string $root)
    {
    }

    /**
     * Read and validate every input without creating temporary files.
     *
     * @return array<string, array{before: string, after: string}>
     */
    public function plan(string $package, ReleaseVersion $target, DateTimeImmutable $date): array
    {
        if (!in_array($package, ['core', 'toolkit', 'skeleton'], true)) {
            throw new RuntimeException("Unknown package: $package.");
        }

        $prefix = "packages/$package/";
        $path = $prefix . 'CHANGELOG.md';
        $before = $this->read($path);
        $reader = new ChangelogReader();
        $current = $reader->latestVersion($before);
        $after = new ChangelogPreparer($reader)->prepare($before, $target, $date);
        $changes = [$path => compact('before', 'after')];

        $updater = new DocumentationUpdater();
        foreach ($updater->replacements($package, $current, $target) as $file => $pairs) {
            $path = $prefix . $file;
            $before = $this->read($path);
            $after = $updater->update($path, $before, $pairs);
            if ($before !== $after) {
                $changes[$path] = compact('before', 'after');
            }
        }

        return $changes;
    }

    /**
     * Stage complete replacements next to their originals. Recheck each source
     * before renaming and restore earlier changes if a later replacement fails.
     *
     * @param array<string, array{before: string, after: string}> $changes
     */
    public function apply(array $changes): void
    {
        $staged = [];
        $written = [];
        try {
            foreach ($changes as $path => $change) {
                $this->verify($path, $change['before']);
                $staged[$path] = $this->stage($path, $change['after']);
            }

            foreach ($staged as $path => $temporary) {
                $this->verify($path, $changes[$path]['before']);
                if (!rename($temporary, $this->root . '/' . $path)) {
                    throw new RuntimeException("Cannot replace $path.");
                }
                $written[] = $path;
            }
        } catch (\Throwable $failure) {
            $unrestored = [];
            foreach (array_reverse($written) as $path) {
                try {
                    $this->verify($path, $changes[$path]['after']);
                    $staged[$path] = $this->stage($path, $changes[$path]['before']);
                    if (!rename($staged[$path], $this->root . '/' . $path)) {
                        $unrestored[] = $path;
                    }
                } catch (\Throwable) {
                    $unrestored[] = $path;
                }
            }
            if ($unrestored !== []) {
                throw new RuntimeException('Review incomplete rollback of ' . implode(', ', $unrestored), 0, $failure);
            }
            throw $failure;
        } finally {
            foreach ($staged as $temporary) {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        }
    }

    /** Reject symlinks and paths outside the package documentation tree. */
    private function read(string $path): string
    {
        if (!preg_match('~\Apackages/(core|toolkit|skeleton)/(?:docs/(?:architecture/)?)?[a-zA-Z-]+\.md\z~', $path)) {
            throw new RuntimeException("Unexpected document path: $path.");
        }

        $file = $this->root;
        foreach (explode('/', $path) as $component) {
            $file .= '/' . $component;
            if (is_link($file)) {
                throw new RuntimeException("Refusing a symbolic link in $path.");
            }
        }

        $contents = is_file($file) ? file_get_contents($file) : false;
        if ($contents === false) {
            throw new RuntimeException("Missing or unreadable document: $path.");
        }

        return $contents;
    }

    /** Avoid replacing a file edited after the plan was computed. */
    private function verify(string $path, string $expected): void
    {
        clearstatcache(true);
        if ($this->read($path) !== $expected) {
            throw new RuntimeException("Document changed during preparation: $path.");
        }
    }

    /** Stage all bytes and preserve the original file permission bits. */
    private function stage(string $path, string $contents): string
    {
        $file = $this->root . '/' . $path;
        $temporary = tempnam(dirname($file), 'nrr');
        if ($temporary === false) {
            throw new RuntimeException("Cannot stage $path.");
        }
        $mode = fileperms($file);
        if (
            realpath(dirname($temporary)) !== realpath(dirname($file))
            || $mode === false
            || file_put_contents($temporary, $contents) !== strlen($contents)
            || !chmod($temporary, $mode & 0777)
        ) {
            unlink($temporary);
            throw new RuntimeException("Cannot stage $path.");
        }

        return $temporary;
    }
}
