<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\File;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Generator\FileGenerator;
use Symfony\Component\Filesystem\Path;

/**
 * Writes batches of generated files to the filesystem.
 *
 * Checks destination availability before writing any file.
 * Delegates individual file creation to the Core file generator.
 *
 * Duplicate destinations are detected using canonical paths
 * with ASCII case-insensitive comparison to preserve portability
 * across filesystems with different case sensitivity rules.
 *
 * Original destination paths are preserved during file creation.
 *
 * Does not guarantee atomic writes or rollback when a
 * filesystem operation fails during generation.
 */
final readonly class GeneratedFileWriter
{
    /**
     * Creates the generated file writer.
     *
     * @param FileGenerator $fileGenerator Individual file generator.
     */
    public function __construct(
        private FileGenerator $fileGenerator,
    ) {
    }

    /**
     * Writes the supplied files after checking all destinations.
     *
     * Canonical paths are used for duplicate detection while
     * preserving the original paths for filesystem operations.
     *
     * @param list<GeneratedFile> $files Files to generate.
     * @param bool $dryRun Check all destinations without creating files.
     *
     * @throws FileGenerationException If a destination is duplicated,
     *                                 already exists or file creation fails.
     */
    public function write(array $files, bool $dryRun = false): void
    {
        $destinations = [];

        foreach ($files as $file) {
            $canonicalPath = strtolower(Path::canonicalize($file->path));

            if (isset($destinations[$canonicalPath])) {
                throw new FileGenerationException(sprintf(
                    'Duplicate destination "%s".',
                    $file->path,
                ));
            }

            if (file_exists($file->path) || is_link($file->path)) {
                throw new FileGenerationException(sprintf(
                    'Destination "%s" already exists.',
                    $file->path,
                ));
            }

            $destinations[$canonicalPath] = true;
        }

        if ($dryRun) {
            return;
        }

        foreach ($files as $file) {
            $this->fileGenerator->generate(
                path: $file->path,
                contents: $file->contents,
            );
        }
    }
}
