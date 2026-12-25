<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Controller;

use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\HistoryController;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ControllerDiscoveryTest extends TestBase
{
    /**
     * @param class-string $moduleClass Module class to inspect.
     * @param list<class-string> $expectedControllers Expected controller classes.
     */
    #[DataProvider('controllerDiscoveryProvider')]
    public function testDiscoversExpectedControllers(
        string $moduleClass,
        array $expectedControllers,
    ): void {
        $discovery = new ControllerDiscovery();

        $controllers = $discovery->discover($moduleClass);

        $this->assertSame(
            $expectedControllers,
            $controllers,
        );
    }

    /**
     * @param 'file'|'directory'|'junction' $linkType Filesystem link type.
     */
    #[DataProvider('filesystemLinkProvider')]
    public function testIgnoresLinkedControllerPaths(
        string $linkType,
    ): void {
        $root = $this->tools
            ->filesystem()
            ->createTemporaryDirectory();

        $this->prepareLinkedController(
            root: $root,
            linkType: $linkType,
        );

        $moduleClass = $this->createAndLoadTemporaryModule(
            directory: $root,
            linkType: $linkType,
        );

        $discovery = new ControllerDiscovery();

        $this->assertSame(
            [],
            $discovery->discover($moduleClass),
        );
    }

    /**
     * @return iterable<string, array{class-string, list<class-string>}>
     */
    public static function controllerDiscoveryProvider(): iterable
    {
        yield 'module without controller directory' => [
            AttributedHttpModule::class,
            [],
        ];

        yield 'module with instantiable and non-instantiable controllers' => [
            WeatherModule::class,
            [
                ForecastController::class,
                HistoryController::class,
            ],
        ];
    }

    /**
     *
     * @return iterable<string, array{'file'|'directory'|'junction'}>
     */
    public static function filesystemLinkProvider(): iterable
    {
        yield 'linked controller file' => [
            'file',
        ];

        yield 'linked controller directory' => [
            'directory',
        ];

        yield 'Windows controller directory junction' => [
            'junction',
        ];
    }

    /**
     * Creates an isolated controller fixture using the
     * requested filesystem link configuration.
     *
     * Verifies that the original controller is autoloadable
     * and that the link exposes the expected controller file
     * before executing the discovery assertions.
     *
     * @param string $root Temporary module directory.
     * @param 'file'|'directory'|'junction' $linkType Filesystem link type.
     */
    private function prepareLinkedController(
        string $root,
        string $linkType,
    ): void {
        $directory = $root . '/Controller';

        $fixture = dirname(__DIR__, 3)
            . '/Fixtures/Modules/Weather/Controller/ForecastController.php';

        $this->assertFileExists($fixture);
        $this->assertTrue(class_exists(ForecastController::class));

        if ($linkType !== 'file') {
            $target = $root . '/External';

            $this->assertTrue(mkdir($target));

            $this->assertTrue(
                copy($fixture, $target . '/ForecastController.php'),
            );

            $link = $directory;
        } else {
            $this->assertTrue(mkdir($directory));

            $target = $fixture;
            $link = $directory . '/ForecastController.php';
        }

        if ($linkType === 'junction') {
            $this->createWindowsJunction(
                destination: $target,
                junction: $link,
            );

            $this->assertNotFalse(readlink($link));
        } else {
            $this->createSymbolicLink(
                destination: $target,
                link: $link,
            );

            $this->assertTrue(is_link($link));
        }

        $this->assertFileExists(
            $directory . '/ForecastController.php',
        );
    }

    /**
     * Creates and loads an isolated HTTP module fixture.
     *
     * Each filesystem link configuration uses a distinct
     * module class to prevent class declaration conflicts
     * within the same PHP process.
     *
     * @param string $directory Temporary module directory.
     * @param 'file'|'directory'|'junction' $linkType Filesystem link type.
     *
     * @return class-string Fully qualified module class name.
     */
    private function createAndLoadTemporaryModule(
        string $directory,
        string $linkType,
    ): string {
        $name = match ($linkType) {
            'file' => 'LinkedFileModule',
            'directory' => 'LinkedDirectoryModule',
            'junction' => 'JunctionModule',
        };

        $path = $directory . '/Module.php';

        $source = <<<'PHP_MODULE'
            <?php

            declare(strict_types=1);

            namespace NomadRelay\Tests\Fixtures\Modules\Weather;

            final class %1$s extends \NomadRelay\Modules\AbstractHttpModule
            {
            }

            return %1$s::class;
            PHP_MODULE;

        $this->assertNotFalse(
            file_put_contents($path, sprintf($source, $name)),
        );

        $moduleClass = require $path;

        $this->assertIsString($moduleClass);
        $this->assertTrue(class_exists($moduleClass));

        return $moduleClass;
    }
}
