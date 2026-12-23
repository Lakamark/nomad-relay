<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeModuleCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\ModuleGenerator;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use Random\RandomException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Filesystem\Path;
use Twig\Loader\FilesystemLoader;

/**
 * Tests module scaffolding through the console application.
 */
final class MakeModuleCommandIntegrationTest extends TestBase
{
    /**
     * @throws RandomException
     */
    public function testGeneratesModuleThroughConsoleApplication(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 5),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

        $command = new MakeModuleCommand(
            generator: $generator,
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules\\Community',
        );

        $application = new ConsoleFactory()->create(
            name: 'NomadRelay',
            version: 'test',
            commands: [$command],
        );

        $tester = $this->console
            ->createApplicationTester($application);

        $statusCode = $tester->run([
            'command' => 'make:module',
            'name' => 'Weather',
        ]);

        $expectedPath = Path::join(
            $directory,
            'Weather',
            'WeatherModule.php',
        );

        $fixturePath = Path::join(
            dirname(__DIR__, 4),
            'Fixtures',
            'Generator',
            'WeatherModule.php',
        );

        $this->assertSame(
            Command::SUCCESS,
            $statusCode,
        );

        $this->assertFileExists($expectedPath);
        $this->assertFileExists($fixturePath);

        $expectedContents = file_get_contents($fixturePath);

        $this->assertNotFalse($expectedContents);

        $this->assertSame(
            $expectedContents,
            file_get_contents($expectedPath),
        );

        $this->assertStringContainsString(
            'Module generated successfully:',
            $tester->getDisplay(),
        );
    }

    public function testGeneratesAttributeBasedHttpModuleThroughConsole(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 5),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

        $command = new MakeModuleCommand(
            generator: $generator,
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Console',
        );

        $application = new ConsoleFactory()->create(
            name: 'NomadRelay',
            version: 'test',
            commands: [$command],
        );

        $tester = $this->console
            ->createApplicationTester($application);

        $statusCode = $tester->run([
            'command' => 'make:module',
            'name' => 'Dashboard',
            '--http' => true,
            '--attributes' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $statusCode);

        $path = Path::join(
            $directory,
            'Dashboard',
            'DashboardModule.php',
        );

        $this->assertFileExists($path);

        $controllerPath = Path::join(
            $directory,
            'Dashboard',
            'Controller',
            'DashboardController.php',
        );

        $this->assertFileExists($controllerPath);

        require_once $controllerPath;
        require_once $path;

        $className = 'NomadRelayGenerated\\Console\\Dashboard\\DashboardModule';

        if (!class_exists($className, false)) {
            $this->fail(sprintf(
                'Generated module class "%s" does not exist.',
                $className,
            ));
        }

        $container = new ContainerFactory()->create();

        $module = $container->get($className);

        $this->assertInstanceOf(
            AbstractHttpModule::class,
            $module,
        );

        $module->load();

        $routes = [...$module->routes()];

        $this->assertCount(1, $routes);
        $this->assertInstanceOf(RouteDefinition::class, $routes[0]);
        $this->assertSame('dashboard.index', $routes[0]->name);
        $this->assertSame('/api/dashboard', $routes[0]->path);
        $this->assertSame(['GET'], $routes[0]->methods);
    }
}
