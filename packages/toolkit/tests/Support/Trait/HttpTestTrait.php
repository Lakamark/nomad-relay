<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support\Trait;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Routing\Controller\ControllerRouteCollection;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Routing\Router;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;
use Psr\Container\ContainerInterface;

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

        $this->loadFixture($controllerPath);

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
     *
     * @return array{
     *     module: class-string<ModuleInterface>,
     *     controller: class-string
     * }
     */
    protected function generateAndLoadHttpModule(
        string $name,
        bool $attributes = false,
    ): array {
        $directory = $this->filesystem->createTemporaryDirectory();

        $namespace = 'NomadRelayGenerated\\Http';

        $result = $this->createModuleGenerator()->generateFiles(
            name: $name,
            baseDirectory: $directory,
            baseNamespace: $namespace,
            options: new ModuleGenerationOptions(
                http: true,
                attributes: $attributes,
            ),
        );

        $this->loadFixtures(...$result->paths());

        $moduleClass = sprintf(
            '%s\\%s\\%sModule',
            $namespace,
            $name,
            $name,
        );

        $controllerClass = sprintf(
            '%s\\%s\\Controller\\%sController',
            $namespace,
            $name,
            $name,
        );

        $this->assertTrue(class_exists($moduleClass, false));
        $this->assertTrue(class_exists($controllerClass, false));

        $this->assertTrue(
            is_subclass_of($moduleClass, ModuleInterface::class),
        );

        return [
            'module' => $moduleClass,
            'controller' => $controllerClass,
        ];
    }

    /**
     * Creates a router supporting explicit and discovered module routes.
     *
     * Uses the same application container to resolve controllers
     * and their dependencies.
     *
     * @param ContainerInterface $container Application service container.
     * @param ModuleInterface ...$modules Active module instances.
     */
    protected function createModuleRouter(
        ContainerInterface $container,
        ModuleInterface ...$modules,
    ): Router {
        $provider = $container->get(ControllerRouteProvider::class);

        $this->assertInstanceOf(ControllerRouteProvider::class, $provider);

        $modules = array_values($modules);

        return new Router(
            modules: $modules,
            controllerRoutes: new ControllerRouteCollection(
                $modules,
                $provider,
            ),
        );
    }
}
