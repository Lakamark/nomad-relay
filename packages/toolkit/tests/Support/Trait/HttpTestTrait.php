<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support\Trait;

use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;

/**
 * Provides reusable helpers for HTTP generator integration tests.
 *
 * Uses bundled Twig templates and real filesystem services
 * provided by GeneratorIntegrationTestCase.
 *
 * @phpstan-require-extends GeneratorIntegrationTestCase
 */
trait HttpTestTrait
{
    /**
     * Generates a module and an additional HTTP controller.
     *
     * Loads the generated controller and verifies its declaration.
     *
     * Each invocation must use a unique combination of module
     * and controller names to prevent class declaration conflicts.
     *
     * @param string $moduleName Target module name.
     * @param string $controllerName Controller name without its suffix.
     *
     * @return class-string Fully qualified generated controller class.
     */
    private function generateAndLoadController(
        string $moduleName,
        string $controllerName,
    ): string {
        $directory = $this->filesystem->createTemporaryDirectory();

        $namespace = 'NomadRelayGenerated\\Controller';

        $this->createModuleGenerator()->generate(
            name: $moduleName,
            baseDirectory: $directory,
            baseNamespace: $namespace,
        );

        $controllerPath = $this->createControllerGenerator()->generate(
            name: $controllerName,
            moduleName: $moduleName,
            baseDirectory: $directory,
            baseNamespace: $namespace,
        );

        require_once $controllerPath;

        $className = sprintf(
            '%s\\%s\\Controller\\%sController',
            $namespace,
            $moduleName,
            $controllerName,
        );

        $this->assertTrue(class_exists($className, false));

        return $className;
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
