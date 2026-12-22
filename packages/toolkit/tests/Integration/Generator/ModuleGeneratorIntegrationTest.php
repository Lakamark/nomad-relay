<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Toolkit\Generator\ModuleGenerationOptions;
use NomadRelay\Toolkit\Generator\ModuleGenerator;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use Random\RandomException;
use ReflectionClass;
use ReflectionException;
use Symfony\Component\Filesystem\Path;
use Twig\Error\Error;
use Twig\Loader\FilesystemLoader;

/**
 * Tests module generation using the bundled PHP template.
 */
final class ModuleGeneratorIntegrationTest extends TestBase
{
    /**
     * @throws RandomException
     * @throws Error
     */
    public function testGeneratesModuleUsingBundledTemplate(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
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

        $path = $generator->generate(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules\\Community',
        );

        $fixturePath = Path::join(
            dirname(__DIR__, 2),
            'Fixtures',
            'Generator',
            'WeatherModule.php',
        );

        $this->assertFileExists($fixturePath);

        $expectedContents = file_get_contents($fixturePath);

        $this->assertNotFalse($expectedContents);
        $this->assertFileExists($path);

        $this->assertSame(
            $expectedContents,
            file_get_contents($path),
        );
    }

    /**
     * @throws RandomException
     * @throws Error
     * @throws ReflectionException
     */
    public function testGeneratedModuleImplementsModuleInterface(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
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

        $path = $generator->generate(
            name: 'Clock',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Modules',
        );

        require_once $path;

        $className = 'NomadRelayGenerated\\Modules\\Clock\\ClockModule';

        if (!class_exists($className, false)) {
            $this->fail(sprintf(
                'Generated module class "%s" does not exist.',
                $className,
            ));
        }

        $module = new $className();

        $this->assertInstanceOf(
            ModuleInterface::class,
            $module,
        );

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isInstantiable());

        $module->load();
    }

    /**
     * @throws RandomException
     * @throws Error
     * @throws ReflectionException
     */
    public function testGeneratesHttpModule(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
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

        $path = $generator->generate(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
            ),
        );

        $this->assertFileExists($path);

        require_once $path;

        $className = 'NomadRelayGenerated\\Http\\Weather\\WeatherModule';

        if (!class_exists($className, false)) {
            $this->fail(sprintf(
                'Generated module class "%s" does not exist.',
                $className,
            ));
        }

        $module = new $className();

        $this->assertInstanceOf(
            ModuleInterface::class,
            $module,
        );

        $this->assertInstanceOf(
            RoutesProviderInterface::class,
            $module,
        );

        $this->assertNotInstanceOf(
            AbstractHttpModule::class,
            $module,
        );

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isInstantiable());

        $module->load();

        $this->assertSame(
            [],
            [...$module->routes()],
        );
    }

    public function testGeneratesAttributeBasedHttpModule(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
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

        $path = $generator->generate(
            name: 'Forecast',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
                attributes: true,
            ),
        );

        $this->assertFileExists($path);

        require_once $path;

        $className = 'NomadRelayGenerated\\Http\\Forecast\\ForecastModule';

        if (!class_exists($className, false)) {
            $this->fail(sprintf(
                'Generated module class "%s" does not exist.',
                $className,
            ));
        }

        $module = new $className();

        $this->assertInstanceOf(
            AbstractHttpModule::class,
            $module,
        );

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isInstantiable());

        $module->load();

        $this->assertSame([], [...$module->routes()]);
    }
}
