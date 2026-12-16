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
     * Determines whether a commit is an ancestor of another commit.
     *
     * A commit is considered an ancestor of itself.
     *
     * @param string $ancestor Reference identifying the potential ancestor.
     * @param string $descendant Reference identifying the descendant.
     *
     * @throws InvalidArgumentException When either reference is empty,
     *                                  blank or contains null bytes.
     * @throws RuntimeException When Git cannot determine ancestry.
     */
    public function isAncestor(
        string $ancestor,
        string $descendant,
    ): bool {
        $this->validateReference($ancestor);
        $this->validateReference($descendant);

        $result = $this->execute(
            'merge-base',
            '--is-ancestor',
            '--end-of-options',
            $ancestor,
            $descendant,
        );

        return match ($result['exitCode']) {
            0 => true,
            1 => false,
            default => throw $this->commandFailed(
                exitCode:  $result['exitCode'],
                error: $result['error'],
            ),
        };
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
     * Executes a Git command that requires a successful exit code.
     *
     * @throws RuntimeException When the command fails.
     */
    private function run(string ...$arguments): string
    {
        $result = $this->execute(...$arguments);

        if ($result['exitCode'] !== 0) {
            throw $this->commandFailed(
                exitCode: $result['exitCode'],
                error: $result['error'],
            );
        }

        return $result['output'];
    }

    /**
     * Executes a Git command and captures its output and exit code.
     *
     * The caller is responsible for interpreting the exit code.
     *
     * @return array{exitCode: int, output: string, error: string}
     *
     * @throws RuntimeException When the process cannot be started
     *                          or its output cannot be read.
     */
    private function execute(string ...$arguments): array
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

            if ($output === false) {
                throw new RuntimeException(
                    'Unable to read the Git command output.',
                );
            }

            if (!rewind($stderr)) {
                throw new RuntimeException(
                    'Unable to rewind the Git error stream.',
                );
            }

            $error = stream_get_contents($stderr);

            if ($error === false) {
                throw new RuntimeException(
                    'Unable to read the Git error stream.',
                );
            }

            return [
                'exitCode' => $exitCode,
                'output' => trim($output),
                'error' => trim($error),
            ];
        } finally {
            fclose($stderr);
        }
    }

    /**
     * Creates an exception describing a failed Git command.
     */
    private function commandFailed(
        int $exitCode,
        string $error,
    ): RuntimeException {
        return new RuntimeException(
            'Git command failed: ' . $error,
            $exitCode,
        );
    }
}
