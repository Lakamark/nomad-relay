<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Module;

use Countable;
use IteratorAggregate;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\File\GeneratedFile;
use Traversable;

/**
 * Represents the immutable result of a module generation request.
 *
 * Contains the generated files in their original order and indicates
 * whether generation was performed in dry-run mode.
 *
 * Each destination path must be unique within the collection.
 * Path comparison is case-sensitive and does not perform filesystem
 * normalization or symbolic link resolution.
 *
 * The collection supports counting and repeated iteration without
 * modifying its internal state.
 *
 * No filesystem operations are performed by this class.
 *
 * @implements IteratorAggregate<int, GeneratedFile>
 *
 * @see GeneratedFile
 * @see ModuleGenerationOptions
 */
final readonly class ModuleGenerationResult implements
    Countable,
    IteratorAggregate
{
    /**
     * Generated files in their original order.
     *
     * @var non-empty-list<GeneratedFile>
     */
    public array $files;

    /**
     * Creates a validated module generation result.
     *
     * @param array<array-key, mixed> $files Generated files to collect.
     * @param bool $dryRun Whether generation was performed in preview mode.
     *
     * @throws InvalidGenerationArgumentException If the collection is
     *         empty, contains invalid entries or duplicate paths.
     */
    public function __construct(
        array $files,
        public bool $dryRun = false,
    ) {
        $validatedFiles = [];
        $paths = [];

        foreach ($files as $file) {
            if (!$file instanceof GeneratedFile) {
                throw new InvalidGenerationArgumentException(
                    'Every entry must be an instance of GeneratedFile.',
                );
            }

            if (isset($paths[$file->path])) {
                throw new InvalidGenerationArgumentException(
                    'Generated file paths must be unique.',
                );
            }

            $paths[$file->path] = true;
            $validatedFiles[] = $file;
        }

        if ($validatedFiles === []) {
            throw new InvalidGenerationArgumentException(
                'At least one generated file is required.',
            );
        }

        $this->files = $validatedFiles;
    }

    /**
     * Returns the destination paths in generation order.
     *
     * @return non-empty-list<string>
     */
    public function paths(): array
    {
        return array_map(
            static fn (GeneratedFile $file): string => $file->path,
            $this->files,
        );
    }

    /**
     * Returns the number of generated files.
     *
     * @return positive-int
     */
    public function count(): int
    {
        return count($this->files);
    }

    /**
     * Iterates over the generated files in their original order.
     *
     * @return Traversable<int, GeneratedFile>
     */
    public function getIterator(): Traversable
    {
        yield from $this->files;
    }
}
