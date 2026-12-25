<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Routing\AttributeRouteReader;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeControllerCommand;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeModuleCommand;
use NomadRelay\Toolkit\Console\Wizard\ControllerWizard;
use NomadRelay\Toolkit\Console\Wizard\ModuleWizard;
use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/** Exercises console registration, bundled templates, PHP-DI and actual Core route discovery. */
final class MakeControllerCommandIntegrationTest extends GeneratorIntegrationTestCase
{
    /** Additional controllers expose readable attributes without changing the module's provider. */
    public function testAdditionalRoutesRequireExplicitRegistration(): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $namespace = 'GeneratedToolkitConsole';
        $modules = $this->createModuleGenerator();
        $wizard = new ControllerWizard($this->createControllerGenerator(), new ModuleWizard($modules));
        $app = new ConsoleFactory()->create('Test', '1', commands: [
            new MakeModuleCommand($modules, $root, $namespace),
            new MakeControllerCommand($wizard, $root, $namespace),
        ]);

        $this->assertTrue($app->has('make:controller'));

        $tester = $this->console->createApplicationTester($app);
        $this->assertSame(Command::INVALID, $tester->run([
            'command' => 'make:controller',
            'name' => 'Forecast',
            '--module' => 'Weather',
            '--no-interaction' => true,
        ]));

        $this->assertDirectoryDoesNotExist("$root/Weather");
        $this->assertSame(Command::SUCCESS, $tester->run([
            'command' => 'make:module',
            'name' => 'Weather',
            '--http' => true,
            '--attributes' => true,
        ]));

        $dir = "$root/Weather";
        $parent = "$dir/WeatherModule.php";
        $original = file_get_contents($parent);
        $this->assertIsString($original);
        require_once "$dir/Controller/WeatherController.php";
        require_once $parent;
        $container = new ContainerFactory()->create();
        foreach (['Forecast', 'History'] as $name) {
            $this->assertSame(Command::SUCCESS, $tester->run([
                'command' => 'make:controller',
                'name' => $name,
                '--module' => 'Weather',
                '--attributes' => true,
            ]));

            require_once "$dir/Controller/{$name}Controller.php";

            $class = $namespace . '\\Weather\\Controller\\' . $name . 'Controller';

            $this->assertTrue(class_exists($class, false));

            $controller = $container->get($class);

            $this->assertIsObject($controller);
            $this->assertSame($class, $controller::class);

            $routes = [...AttributeRouteReader::read($controller)];

            $this->assertCount(1, $routes);

            $path = '/api/weather/' . strtolower($name);

            $this->assertSame($path, $routes[0]->path);
            $this->assertSame('weather.' . strtolower($name) . '.index', $routes[0]->name);
            $response = ($routes[0]->handler)(Request::create($path));

            $this->assertInstanceOf(JsonResponse::class, $response);
            $this->assertSame('[]', $response->getContent());
        }

        $this->assertSame($original, file_get_contents($parent));

        $module = $container->get($namespace . '\\Weather\\WeatherModule');
        $this->assertInstanceOf(AbstractHttpModule::class, $module);
        $this->assertSame(['/api/weather'], array_column([...$module->routes()], 'path'));
    }
}
