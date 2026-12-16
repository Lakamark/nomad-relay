<?php

declare(strict_types=1);

namespace NomadRelay\Generator;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Generates files without overwriting existing content.
 *
 * Accepts trusted local filesystem paths and creates missing
 * parent directories when necessary.
 *
 * Rejects symbolic links at the destination, including dangling links.
 * Existing symbolic links and junctions in parent directories
 * are permitted.
 *
 * Attempts to remove incomplete files when a write or close
 * operation reports a failure.
 *
 * This generator does not provide filesystem isolation or
 * protection against concurrent path replacement.
 */
final readonly class FileGenerator
{
    /**
     * Creates the file generator.
     *
     * @param Filesystem $filesystem Filesystem operations.
     */
    public function __construct(
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /**
     * Creates a new file with the supplied contents.
     *
     * @param string $path Destination file path.
     * @param string $contents File contents.
     *
     * @throws FileGenerationException If directory creation,
     *                                  file creation, writing,
     *                                  closing or cleanup fails.
     */
    public function generate(
        string $path,
        string $contents,
    ): void {
        if ($path === '') {
            throw new InvalidGenerationArgumentException(
                'The destination path must not be empty.',
            );
        }

        if (preg_match('/\A[a-zA-Z0-9+.-]+:\/\//', $path) === 1) {
            throw new InvalidGenerationArgumentException(
                'Stream wrappers are not supported.',
            );
        }

        if (str_contains($path, "\0")) {
            throw new InvalidGenerationArgumentException(
                'The destination path must not contain null bytes.',
            );
        }

        $this->ensureDirectory(dirname($path));

        if (is_link($path)) {
            throw new FileGenerationException(sprintf(
                'Cannot generate a file at symbolic link "%s".',
                $path,
            ));
        }

        $handle = @fopen($path, 'xb');

        if ($handle === false) {
            throw new FileGenerationException(sprintf(
                'Unable to create file "%s".',
                $path,
            ));
        }

        try {
            $written = @fwrite($handle, $contents);
        } finally {
            $closed = @fclose($handle);
        }

        if ($written !== strlen($contents)) {
            $this->handleIncompleteFile(
                $path,
                new FileGenerationException(sprintf(
                    'Unable to write the complete file "%s".',
                    $path,
                )),
            );
        }

        if (!$closed) {
            $this->handleIncompleteFile(
                $path,
                new FileGenerationException(sprintf(
                    'Unable to close file "%s".',
                    $path,
                )),
            );
        }
    }

    /**
     * Creates the destination directory and its missing parents.
     *
     * @param string $directory Directory path to create.
     *
     * @throws FileGenerationException If the directory cannot be created.
     */
    private function ensureDirectory(string $directory): void
    {
        try {
            $this->filesystem->mkdir($directory);
        } catch (IOException $exception) {
            throw new FileGenerationException(
                sprintf(
                    'Unable to create directory "%s".',
                    $directory,
                ),
                previous: $exception,
            );
        }
    }

    /**
     * Attempts to remove an incomplete file and reports the failure.
     *
     * @param string $path File path to remove.
     * @param FileGenerationException $cause Original generation failure.
     *
     * @throws FileGenerationException Always.
     */
    private function handleIncompleteFile(
        string $path,
        FileGenerationException $cause,
    ): never {
        if (!@unlink($path)) {
            throw new FileGenerationException(
                sprintf(
                    'Unable to remove incomplete file "%s".',
                    $path,
                ),
                previous: $cause,
            );
        }

        throw $cause;
    }
}
