<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support;

use FilesystemIterator;
use InvalidArgumentException;
use Random\RandomException;
use RuntimeException;
use Symfony\Component\Filesystem\Path;

/**
 * Provides reusable filesystem tools for tests.
 *
 * Tracks temporary directories created by this instance
 * to support controlled cleanup.
 *
 * This class is intended exclusively for testing purposes.
 */
final class FilesystemTools
{
    /**
     * Temporary directories owned by this instance.
     *
     * @var list<string>
     */
    private array $temporaryDirectories = [];

    /**
     * Creates an isolated temporary directory.
     *
     * @return string The created directory path.
     *
     * @throws RuntimeException If the directory cannot be created.
     * @throws RandomException
     */
    public function createTemporaryDirectory(): string
    {
        $directory = Path::join(
            sys_get_temp_dir(),
            'nomad-relay-' . bin2hex(random_bytes(16)),
        );

        if (!@mkdir($directory, 0700)) {
            throw new RuntimeException(sprintf(
                'Unable to create temporary directory "%s".',
                $directory,
            ));
        }

        $this->temporaryDirectories[] = $directory;

        return $directory;
    }

    /**
     * Attempts to create a symbolic link to a file.
     *
     * Relative destinations are resolved from the directory
     * containing the symbolic link.
     *
     * The original working directory is restored regardless
     * of whether symbolic link creation succeeds.
     *
     * @param string $destination Absolute or relative target path.
     * @param string $link Path of the symbolic link to create.
     *
     * @return bool Whether the symbolic link was created.
     *
     * @throws RuntimeException If the working directory cannot
     *                          be retrieved, changed or restored.
     */
    public function tryCreateSymbolicLink(
        string $destination,
        string $link,
    ): bool {
        $workingDirectory = getcwd();

        if ($workingDirectory === false) {
            throw new RuntimeException(
                'Unable to retrieve the current working directory.',
            );
        }

        $directory = dirname($link);

        if (!@chdir($directory)) {
            throw new RuntimeException(sprintf(
                'Unable to change the working directory to "%s".',
                $directory,
            ));
        }

        try {
            return @symlink($destination, basename($link));
        } finally {
            if (!@chdir($workingDirectory)) {
                throw new RuntimeException(sprintf(
                    'Unable to restore the working directory to "%s".',
                    $workingDirectory,
                ));
            }
        }
    }

    /**
     * Removes a temporary directory owned by this instance.
     *
     * @param string $directory Temporary directory to remove.
     *
     * @throws InvalidArgumentException If the directory is not owned.
     * @throws RuntimeException If cleanup fails.
     */
    public function removeTemporaryDirectory(string $directory): void
    {
        $index = array_search(
            $directory,
            $this->temporaryDirectories,
            true,
        );

        if ($index === false) {
            throw new InvalidArgumentException(sprintf(
                'Temporary directory "%s" is not owned by this instance.',
                $directory,
            ));
        }

        $this->removePath($directory);

        array_splice(
            $this->temporaryDirectories,
            $index,
            1,
        );
    }

    /**
     * Removes all temporary directories owned by this instance.
     *
     * @throws RuntimeException If cleanup fails.
     */
    public function cleanup(): void
    {
        foreach ($this->temporaryDirectories as $directory) {
            $this->removeTemporaryDirectory($directory);
        }
    }

    /**
     * Recursively removes a filesystem path without following symbolic links.
     *
     * @param string $path Filesystem path to remove.
     *
     * @throws RuntimeException If the path cannot be removed.
     */
    private function removePath(string $path): void
    {
        clearstatcache(true, $path);

        if (is_link($path) || $this->isWindowsJunction($path)) {
            $this->removeLink($path);

            return;
        }

        if (is_file($path)) {
            if (!@unlink($path)) {
                throw new RuntimeException(sprintf(
                    'Unable to remove file "%s".',
                    $path,
                ));
            }

            return;
        }

        if (!file_exists($path)) {
            return;
        }

        if (!is_dir($path)) {
            throw new RuntimeException(sprintf(
                'Unsupported filesystem path "%s".',
                $path,
            ));
        }

        $iterator = new FilesystemIterator(
            $path,
            FilesystemIterator::SKIP_DOTS
            | FilesystemIterator::CURRENT_AS_FILEINFO
            | FilesystemIterator::KEY_AS_PATHNAME,
        );

        foreach ($iterator as $pathname => $entry) {
            $this->removePath($pathname);
        }

        unset($iterator);

        if (!@rmdir($path)) {
            throw new RuntimeException(sprintf(
                'Unable to remove directory "%s".',
                $path,
            ));
        }
    }

    /**
     * Removes a link without traversing its target.
     *
     * Supports directory links and junctions on Windows.
     *
     * @param string $path Link path to remove.
     *
     * @throws RuntimeException If the link cannot be removed.
     */
    private function removeLink(string $path): void
    {
        if (@unlink($path)) {
            return;
        }

        if (PHP_OS_FAMILY === 'Windows' && @rmdir($path)) {
            return;
        }

        throw new RuntimeException(sprintf(
            'Unable to remove link "%s".',
            $path,
        ));
    }

    /**
     * Detects Windows junctions not recognized as symbolic links.
     *
     * @param string $path Filesystem path to inspect.
     *
     * @return bool Whether the path matches the junction detection criteria.
     */
    private function isWindowsJunction(string $path): bool
    {
        return PHP_OS_FAMILY === 'Windows'
            && !is_file($path)
            && !is_dir($path)
            && @readlink($path) !== false;
    }
}
