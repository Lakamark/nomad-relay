<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support;

use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;

/**
 * Provides specialized helpers for module integration tests.
 */
abstract class ModuleIntegrationTestCase extends GeneratorIntegrationTestCase
{
    /**
     * Generates an HTTP module and loads its generated PHP files.
     *
     * Each module is generated in an isolated temporary directory.
     * Callers must provide a unique module name to prevent class
     * declaration conflicts within the same PHP process.
     *
     * @param string $name Module name.
     * @param bool $attributes Enable attribute-based route discovery.
     */
    protected function generateAndLoadHttpModule(
        string $name,
        bool $attributes = false,
    ): void {
        $directory = $this->filesystem->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $result = $generator->generateFiles(
            name: $name,
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
                attributes: $attributes,
            ),
        );

        foreach ($result->paths() as $path) {
            require_once $path;
        }
    }
}
