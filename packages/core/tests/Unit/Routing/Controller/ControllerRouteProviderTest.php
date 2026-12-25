<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Controller;

use Error;
use NomadRelay\Exception\Routing\InvalidControllerDiscoveryAttributeError;
use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Tests\Fixtures\Modules\Weather\ManualWeatherModule;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ContainerMockTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ControllerRouteProvider::class)]
final class ControllerRouteProviderTest extends TestBase
{
    use ContainerMockTrait;

    public function testDoesNotResolveControllersWhenDiscoveryIsDisabled(): void
    {
        $container = $this->createUnusedContainer();

        $provider = new ControllerRouteProvider(
            new ControllerDiscovery(),
            new ControllerResolver($container),
        );

        $routes = iterator_to_array(
            $provider->routesFor(ManualWeatherModule::class),
            false,
        );

        $this->assertSame([], $routes);
    }

    public function testDefersControllerResolutionUntilRoutesAreConsumed(): void
    {
        $container = $this->createUnusedContainer();

        $provider = new ControllerRouteProvider(
            new ControllerDiscovery(),
            new ControllerResolver($container),
        );

        $provider->routesFor(WeatherModule::class);
    }

    #[DataProvider('invalidDiscoveryAttributeProvider')]
    public function testRejectsInvalidDiscoveryAttribute(
        string $fixture,
    ): void {
        $path = dirname(__DIR__, 3)
            . '/Fixtures/Modules/Weather/'
            . $fixture;

        $this->assertFileExists($path);

        $moduleClass = require $path;

        $this->assertIsString($moduleClass);
        $this->assertTrue(class_exists($moduleClass));

        $container = $this->createUnusedContainer();

        $provider = new ControllerRouteProvider(
            new ControllerDiscovery(),
            new ControllerResolver($container),
        );

        try {
            iterator_to_array(
                $provider->routesFor($moduleClass),
                false,
            );
        } catch (InvalidControllerDiscoveryAttributeError $error) {
            $this->assertSame(
                sprintf(
                    'Invalid controller discovery attribute on module "%s".',
                    $moduleClass,
                ),
                $error->getMessage(),
            );

            $this->assertInstanceOf(
                Error::class,
                $error->getPrevious(),
            );

            return;
        }

        $this->fail(
            'Expected an InvalidControllerDiscoveryAttributeError.',
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidDiscoveryAttributeProvider(): iterable
    {
        yield 'repeated discovery attribute' => [
            'DuplicateDiscoveryModule.php.fixture',
        ];

        yield 'unexpected positional argument' => [
            'InvalidArgumentDiscoveryModule.php.fixture',
        ];

        yield 'unexpected named argument' => [
            'NamedArgumentDiscoveryModule.php.fixture',
        ];
    }
}
