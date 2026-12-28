<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Support\Skeleton;

use RuntimeException;

/**
 * Executes isolated Skeleton PHP entry points and captures
 * their standard output, error output and exit status.
 */
final readonly class SkeletonProcessRunner
{
    /**
     * Create a process runner bound to an isolated workspace.
     */
    public function __construct(
        private SkeletonWorkspace $workspace,
    ) {
    }

    /**
     * Execute a PHP script within the isolated workspace.
     *
     * @param string $script Absolute path to the PHP entry point.
     * @param list<string> $arguments Additional command-line arguments.
     *
     * @return array{
     *     exitCode: int,
     *     stdout: string,
     *     stderr: string
     * }
     *
     * @throws RuntimeException If the process cannot be started
     *     or its output cannot be read.
     */
    public function run(
        string $script,
        array $arguments = [],
    ): array {
        $directory = $this->workspace->directory;

        $stdout = $directory . '/stdout.log';
        $stderr = $directory . '/stderr.log';

        $process = proc_open(
            [
                PHP_BINARY,
                '-d',
                'auto_prepend_file=',
                $script,
                ...$arguments,
            ],
            [
                1 => ['file', $stdout, 'w'],
                2 => ['file', $stderr, 'w'],
            ],
            $pipes,
            $directory,
        );

        if (!is_resource($process)) {
            throw new RuntimeException(
                'Unable to start the Skeleton PHP process.'
            );
        }

        $exitCode = proc_close($process);

        $output = file_get_contents($stdout);
        $errors = file_get_contents($stderr);

        if ($output === false || $errors === false) {
            throw new RuntimeException(
                'Unable to read the Skeleton process output.'
            );
        }

        return [
            'exitCode' => $exitCode,
            'stdout' => $output,
            'stderr' => $errors,
        ];
    }
}
