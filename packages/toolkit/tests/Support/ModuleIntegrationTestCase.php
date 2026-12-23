<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support;

use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
use Symfony\Component\Filesystem\Path;
use Twig\Loader\FilesystemLoader;

/**
 * Provides shared infrastructure for module integration tests.
 *
 * Creates module generators using the actual bundled templates
 * and filesystem services.
 *
 * Temporary directories and their cleanup are managed by TestBase.
 */
abstract class ModuleIntegrationTestCase extends TestBase
{
    /**
     * Creates a module generator using the bundled Twig templates.
     *
     * Each invocation creates an independent Twig environment
     * and file generator.
     */
    protected function createModuleGenerator(): ModuleGenerator
    {
        $templateDirectory = Path::join(
            dirname(__DIR__, 2),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        return new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );
    }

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
