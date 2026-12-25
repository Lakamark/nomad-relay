<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Routing\Controller;

use NomadRelay\Exception\Routing\InvalidControllerException;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\HistoryController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Support\TestBase;
use stdClass;

final class ControllerResolverIntegrationTest extends TestBase
{
    public function testResolvesRegisteredControllerInstance(): void
    {
        $controller = new ForecastController();

        $container = $this->tools->createContainer([
            ForecastController::class => $controller,
        ]);

        $resolver = new ControllerResolver($container);

        $controllers = $resolver->resolve([
            ForecastController::class,
        ]);

        $this->assertSame(
            [$controller],
            $controllers,
        );
    }

    public function testResolvesControllerThroughAutowiring(): void
    {
        $container = $this->tools->createContainer();

        $resolver = new ControllerResolver($container);

        $controllers = $resolver->resolve([
            ForecastController::class,
        ]);

        $this->assertCount(1, $controllers);

        $this->assertInstanceOf(
            ForecastController::class,
            $controllers[0],
        );
    }

    public function testRejectsIncompatibleControllerInstance(): void
    {
        $container = $this->tools->createContainer([
            ForecastController::class => new stdClass(),
        ]);

        $resolver = new ControllerResolver($container);

        $this->expectException(InvalidControllerException::class);

        $this->expectExceptionMessageIs(sprintf(
            'Controller "%s" expected. Received %s.',
            ForecastController::class,
            stdClass::class,
        ));

        $resolver->resolve([
            ForecastController::class,
        ]);
    }

    public function testInjectsRegisteredControllerDependency(): void
    {
        $service = new WeatherService('Québec');

        $container = $this->tools->createContainer([
            WeatherService::class => $service,
        ]);

        $resolver = new ControllerResolver($container);

        $controllers = $resolver->resolve([
            HistoryController::class,
        ]);

        $this->assertCount(1, $controllers);

        $this->assertInstanceOf(
            HistoryController::class,
            $controllers[0],
        );

        $this->assertSame(
            $service,
            $controllers[0]->weatherService(),
        );
    }

    public function testResolvesMultipleControllersInSuppliedOrder(): void
    {
        $service = new WeatherService('Québec');

        $historyController = new HistoryController($service);
        $forecastController = new ForecastController();

        $container = $this->tools->createContainer([
            ForecastController::class => $forecastController,
            HistoryController::class => $historyController,
        ]);

        $resolver = new ControllerResolver($container);

        $controllers = $resolver->resolve([
            HistoryController::class,
            ForecastController::class,
        ]);

        $this->assertSame(
            [
                $historyController,
                $forecastController,
            ],
            $controllers,
        );
    }
}
