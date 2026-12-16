<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

use InvalidArgumentException;
use RuntimeException;

/**
 * Provides access to a local Git repository for package
 * distribution operations.
 *
 * Git commands are executed directly without an intermediate shell.
 */
final readonly class GitRepository
{
    /**
     * @param string $directory Working directory of the Git repository.
     *
     * @throws InvalidArgumentException When the directory does not exist.
     */
    public function __construct(
        private string $directory,
    ) {
        if (!is_dir($this->directory)) {
            throw new InvalidArgumentException(
                'The Git repository directory does not exist.',
            );
        }
    }

    /**
     * Resolves the Git tree associated with an existing reference.
     *
     * The returned identifier represents the versioned contents
     * independently of commit metadata.
     *
     * @param string $reference Git reference to resolve.
     *
     * @throws InvalidArgumentException When the reference is empty,
     *                                  blank or contains null bytes.
     * @throws RuntimeException When Git cannot resolve the tree.
     */
    public function resolveTree(string $reference): string
    {
        $this->validateReference($reference);

        return $this->run(
            'rev-parse',
            '--verify',
            '--end-of-options',
            $reference . '^{tree}',
        );
    }

    /**
     * Resolves a Git reference to its full commit identifier.
     *
     * The reference must resolve to a commit object.
     *
     * @param string $reference Git reference to resolve.
     *
     * @throws InvalidArgumentException When the reference is empty,
     *                                  blank or contains null bytes.
     * @throws RuntimeException When Git cannot resolve the commit.
     */
    public function resolveCommit(string $reference): string
    {
        $this->validateReference($reference);

        return $this->run(
            'rev-parse',
            '--verify',
            '--end-of-options',
            $reference . '^{commit}',
        );
    }

    /**
     * Validates a Git reference before executing a Git command.
     *
     * Reference resolution and existence checks are delegated to Git.
     *
     * @throws InvalidArgumentException When the reference is empty,
     *                                  blank or contains null bytes.
     */
    private function validateReference(string $reference): void
    {
        if (str_contains($reference, "\0")) {
            throw new InvalidArgumentException(
                'The Git reference must not contain null bytes.',
            );
        }

        if (trim($reference) === '') {
            throw new InvalidArgumentException(
                'The Git reference must not be empty.',
            );
        }
    }

    /**
     * Executes a Git command in the repository working directory.
     *
     * @throws RuntimeException When the process cannot be started
     *                          or the command fails.
     */
    private function run(string ...$arguments): string
    {
        $stderr = tmpfile();

        if ($stderr === false) {
            throw new RuntimeException(
                'Unable to create the Git error stream.',
            );
        }

        try {
            $process = proc_open(
                ['git', ...$arguments],
                [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => $stderr,
                ],
                $pipes,
                $this->directory,
            );

            if (!is_resource($process)) {
                throw new RuntimeException(
                    'Unable to start the Git process.',
                );
            }

            fclose($pipes[0]);

            $output = stream_get_contents($pipes[1]);

            fclose($pipes[1]);

            $exitCode = proc_close($process);

            if ($exitCode !== 0) {
                rewind($stderr);

                $error = stream_get_contents($stderr);

                throw new RuntimeException(
                    'Git command failed: ' . trim((string) $error),
                    $exitCode,
                );
            }

            if ($output === false) {
                throw new RuntimeException(
                    'Unable to read the Git command output.',
                );
            }

            return trim($output);
        } finally {
            fclose($stderr);
        }
    }
}
