<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Configuration;

use NomadRelay\Toolkit\Generator\GenerationPath;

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
     * Create an immutable generator configuration.
     *
     * @param string $moduleDirectory Base module directory.
     * @param string $moduleNamespace Base PHP module namespace.
     */
    private function __construct(
        public string $moduleDirectory,
        public string $moduleNamespace,
    ) {
    }

    /**
     * Create generator settings using the default NomadRelay
     * application directory and namespace conventions.
     *
     * @param string $projectDirectory Application root directory.
     *
     * @return self Default generator configuration.
     */
    public static function defaults(string $projectDirectory): self
    {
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
