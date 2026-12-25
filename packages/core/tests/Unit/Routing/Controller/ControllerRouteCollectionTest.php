<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Controller;

use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Routing\Controller\ControllerRouteCollection;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\HistoryController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;

final class ControllerRouteCollectionTest extends TestBase
{
    #[DataProvider('collectionOrderProvider')]
    public function testResolvesControllersOnlyOnce(
        bool $diagnosticsFirst,
    ): void {
        {
            $container = $this->createMock(ContainerInterface::class);

            $container
                ->expects($this->exactly(2))
                ->method('get')
                ->willReturnMap([
                    [
                        ForecastController::class,
                        new ForecastController(),
                    ],
                    [
                        HistoryController::class,
                        new HistoryController(
                            new WeatherService('Montreal'),
                        ),
                    ],
                ]);

            $provider = new ControllerRouteProvider(
                new ControllerDiscovery(),
                new ControllerResolver($container),
            );

            $collection = new ControllerRouteCollection(
                [new WeatherModule()],
                $provider,
            );

        if ($diagnosticsFirst) {
            $registrations = iterator_to_array(
                $collection->registrations(),
                false,
            );

            $first = $collection->routes();
        } else {
            $first = $collection->routes();

            $registrations = iterator_to_array(
                $collection->registrations(),
                false,
            );
        }

            $second = $collection->routes();

            $repeatedRegistrations = iterator_to_array(
                $collection->registrations(),
                false,
            );

            $this->assertCount(2, $first);
            $this->assertSame($first, $second);

            $this->assertCount(2, $registrations);
            $this->assertCount(2, $repeatedRegistrations);

        foreach ($registrations as $index => $registration) {
            $this->assertSame(
                $first[$index],
                $registration->definition,
            );

            $this->assertSame(
                $registration->definition,
                $repeatedRegistrations[$index]->definition,
            );

            $this->assertEquals(
                $registration->origin,
                $repeatedRegistrations[$index]->origin,
            );
        }
        }
    }

    /**
     * Provides the supported route collection access orders.
     *
     * @return iterable<string, array{bool}>
     */
    public static function collectionOrderProvider(): iterable
    {
        yield 'routing before diagnostics' => [false];

        yield 'diagnostics before routing' => [true];
    }
}
