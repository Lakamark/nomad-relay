<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing;

use NomadRelay\Routing\RouteOrigin;
use NomadRelay\Routing\RouteOriginType;
use NomadRelay\Tests\Fixtures\Container\WeatherModule;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Tests the origin metadata associated with registered routes.
 */
#[CoversClass(RouteOrigin::class)]
final class RouteOriginTest extends TestCase
{
    /**
     * Verifies that application routes have no associated
     * module or controller metadata.
     */
    public function testCreatesApplicationOrigin(): void
    {
        $origin = RouteOrigin::application();

        $this->assertSame(
            RouteOriginType::Application,
            $origin->type,
        );

        $this->assertNull($origin->moduleClass);
        $this->assertNull($origin->controllerClass);
        $this->assertNull($origin->method);
    }

    /**
     * Verifies that a module route preserves its owning module
     * without introducing controller metadata.
     */
    public function testCreatesModuleOrigin(): void
    {
        $origin = RouteOrigin::module(WeatherModule::class);

        $this->assertSame(
            RouteOriginType::Module,
            $origin->type,
        );

        $this->assertSame(
            WeatherModule::class,
            $origin->moduleClass,
        );

        $this->assertNull($origin->controllerClass);
        $this->assertNull($origin->method);
    }

    /**
     * Verifies that a controller route preserves its owning
     * module, controller class and PHP handler method.
     */
    public function testCreatesControllerOrigin(): void
    {
        $origin = RouteOrigin::controller(
            moduleClass: WeatherModule::class,
            controllerClass: ForecastController::class,
            method: 'index',
        );

        $this->assertSame(
            RouteOriginType::Controller,
            $origin->type,
        );

        $this->assertSame(
            WeatherModule::class,
            $origin->moduleClass,
        );

        $this->assertSame(
            ForecastController::class,
            $origin->controllerClass,
        );

        $this->assertSame('index', $origin->method);
    }

    /**
     * Verifies that route origin metadata remains immutable
     * after construction.
     */
    public function testRouteOriginIsImmutable(): void
    {
        $reflection = new ReflectionClass(RouteOrigin::class);

        $this->assertTrue($reflection->isReadOnly());
        $this->assertTrue($reflection->isFinal());
    }

    /**
     * Verifies that route origins must be created through
     * the dedicated factory methods.
     */
    public function testRouteOriginConstructorIsPrivate(): void
    {
        $reflection = new ReflectionClass(RouteOrigin::class);

        $constructor = $reflection->getConstructor();

        $this->assertNotNull($constructor);
        $this->assertTrue($constructor->isPrivate());
    }
}
