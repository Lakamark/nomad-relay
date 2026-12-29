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
     * @param string $script Absolute path or path relative to
     *      the isolated workspace directory.
     * @param list<string> $arguments Additional command-line arguments.
     * @param array<string, string>|null $environment Explicit child process
     *      environment variables or null to inherit the parent environment.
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
        ?array $environment = null,
    ): array {
        $directory = $this->workspace->directory;

        $stdout = $directory . '/stdout.log';
        $stderr = $directory . '/stderr.log';

        // Preserve the Windows system root required by PHP extensions
        // when executing a child process with an isolated environment.
        if ($environment !== null && PHP_OS_FAMILY === 'Windows') {
            $systemRoot = getenv('SystemRoot');

            if ($systemRoot !== false) {
                $environment += ['SystemRoot' => $systemRoot];
            }
        }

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
            $environment,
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
