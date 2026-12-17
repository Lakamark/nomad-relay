<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Support;

use FilesystemIterator;
use NomadRelay\Monorepo\Distribution\GitRepository;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Provides an isolated working directory for each Git integration test.
 *
 * Repositories are initialized only when required by a test.
 */
abstract class GitRepositoryTestCase extends TestCase
{
    protected string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'nomadrelay-git-'
            . bin2hex(random_bytes(16));

        if (!mkdir($directory, 0700)) {
            throw new RuntimeException(
                'Unable to create the temporary Git repository directory.',
            );
        }

        $this->directory = $directory;
    }

    protected function tearDown(): void
    {
        if (isset($this->directory) && is_dir($this->directory)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $this->directory,
                    FilesystemIterator::SKIP_DOTS,
                ),
                RecursiveIteratorIterator::CHILD_FIRST,
            );

            foreach ($iterator as $item) {
                $path = $item->getPathname();

                if ($item->isDir() && !$item->isLink()) {
                    rmdir($path);

                    continue;
                }

                if (PHP_OS_FAMILY === 'Windows' && !$item->isLink()) {
                    chmod($path, 0666);
                }

                unlink($path);
            }

            rmdir($this->directory);
        }

        parent::tearDown();
    }

    /**
     * Initializes an isolated Git repository for tests that require
     * an existing repository.
     */
    protected function initializeRepository(): void
    {
        $this->runGit('init', '--initial-branch=main');
    }

    /**
     * Creates a commit from staged files using a temporary test identity.
     *
     * The configuration applies only to the current Git command.
     */
    protected function createCommit(string $message): void
    {
        $this->runGit(
            '-c',
            'user.name=NomadRelay Tests',
            '-c',
            'user.email=tests@example.com',
            '-c',
            'commit.gpgSign=false',
            'commit',
            '-m',
            $message,
        );
    }

    /**
     * Writes a fixture file and stages it in the temporary repository.
     */
    protected function stageFile(string $filename, string $content): void
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . $filename;

        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException('Unable to write the Git test fixture.');
        }

        $this->runGit('add', '--', $filename);
    }

    /**
     * Creates a committed file and returns the resulting commit identifier.
     *
     * The repository must already be initialized.
     */
    protected function createFileCommit(
        string $filename,
        string $content,
    ): string {
        $this->stageFile($filename, $content);

        $this->createCommit('Update ' . $filename);

        return $this->runGit('rev-parse', 'HEAD');
    }

    /**
     * Prevents Git from discovering repositories above the temporary
     * test directory and restores the original environment afterwards.
     *
     * @param callable(): void $callback
     */
    protected function withoutParentRepository(callable $callback): void
    {
        $previousCeiling = getenv('GIT_CEILING_DIRECTORIES');

        try {
            putenv(
                'GIT_CEILING_DIRECTORIES=' . dirname($this->directory),
            );

            $callback();
        } finally {
            if ($previousCeiling === false) {
                putenv('GIT_CEILING_DIRECTORIES');
            } else {
                putenv('GIT_CEILING_DIRECTORIES=' . $previousCeiling);
            }
        }
    }

    /**
     * Creates a temporary monorepo containing a committed Core package.
     */
    protected function initializePackageRepository(): GitRepository
    {
        $this->initializeRepository();

        $package = $this->directory
            . DIRECTORY_SEPARATOR . 'packages'
            . DIRECTORY_SEPARATOR . 'core';

        if (!mkdir($package, 0700, true)) {
            throw new RuntimeException(
                'Unable to create the package directory.',
            );
        }

        $this->createFileCommit(
            'packages/core/README.md',
            'Example Core package',
        );

        $this->createFileCommit(
            'README.md',
            'Monorepo documentation',
        );

        return new GitRepository($this->directory);
    }

    /**
     * Creates a depth-one clone inside the temporary directory.
     */
    protected function createShallowClone(): string
    {
        $clone = $this->directory . DIRECTORY_SEPARATOR . 'shallow-clone';
        $this->runGit('clone', '--no-local', '--depth=1', '--quiet', $this->directory, $clone);

        return $clone;
    }

    /**
     * Runs a fixture command independently of the production Git wrapper.
     */
    protected function runGit(string ...$arguments): string
    {
        $process = proc_open(
            ['git', ...$arguments],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            $this->directory,
        );

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start Git.');
        }

        fclose($pipes[0]);

        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode !== 0 || $output === false) {
            throw new RuntimeException(
                'Git command failed: ' . trim((string) $error),
            );
        }

        return trim($output);
    }
}
