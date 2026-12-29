<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Configuration;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\GenerationPath;
use NomadRelay\Toolkit\Generator\Validation\GenerationArgumentValidator;

/**
 * Defines the destination directory and PHP namespace
 * used by the application code generators.
 *
 * Configuration is immutable and does not require the
 * destination directory to exist.
 */
final readonly class GeneratorConfig
{
    /**
     * Normalized directory containing generated Community modules.
     */
    public string $moduleDirectory;

    /**
     * Create a custom generator configuration.
     *
     * The module directory and namespace are validated before
     * the configuration becomes available to generators.
     *
     * @param string $moduleDirectory Base directory for generated modules.
     * @param string $moduleNamespace Base PHP namespace for generated modules.
     *
     * @throws InvalidGenerationArgumentException If the directory
     *     or namespace is invalid.
     */
    public function __construct(
        string $moduleDirectory,
        public string $moduleNamespace,
    ) {
        $validator = new GenerationArgumentValidator();

        $validator->validateBaseDirectory($moduleDirectory);
        $validator->validateNamespace($moduleNamespace);

        $this->moduleDirectory = GenerationPath::join($moduleDirectory);
    }

    /**
     * Create the default generator configuration for a project.
     *
     * Generated modules are stored in src/Modules under the
     * App\Modules namespace.
     *
     * @param string $projectDirectory Application root directory.
     *
     * @throws InvalidGenerationArgumentException If the directory is invalid.
     */
    public static function defaults(string $projectDirectory): self
    {
        $validator = new GenerationArgumentValidator();

        $validator->validateBaseDirectory($projectDirectory);

        return new self(
            moduleDirectory: GenerationPath::join(
                $projectDirectory,
                'src',
                'Modules',
            ),
            moduleNamespace: 'App\\Modules',
        );
    }
}
