<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\File;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;

/**
 * Represents a file prepared for generation.
 *
 * Stores the intended destination path and rendered contents
 * without performing filesystem operations.
 *
 * The original path and contents are preserved exactly as supplied.
 * Empty contents are permitted.
 *
 * Destination availability, write permissions and filesystem
 * validation remain the responsibility of the writing service.
 */
final readonly class GeneratedFile
{
    /**
     * Creates an immutable representation of a generated file.
     *
     * @param string $path Intended destination path.
     * @param string $contents File contents to write.
     *
     * @throws InvalidGenerationArgumentException If the path is blank
     *         or contains a null byte.
     */
    public function __construct(
        public string $path,
        public string $contents,
    ) {
        if (trim($this->path) === '') {
            throw new InvalidGenerationArgumentException(
                'Generated file path must not be empty.',
            );
        }

        if (str_contains($this->path, "\0")) {
            throw new InvalidGenerationArgumentException(
                'Generated file path must not contain null bytes.',
            );
        }
    }
}
