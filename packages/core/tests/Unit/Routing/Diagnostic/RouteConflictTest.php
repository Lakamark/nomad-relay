<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Diagnostic;

use NomadRelay\Routing\Diagnostic\RouteConflict;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Routing\RouteOrigin;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests route conflict metadata and backward compatibility.
 */
#[CoversClass(RouteConflict::class)]
final class RouteConflictTest extends TestBase
{
    /**
     * Verifies that conflicts preserve the registration
     * origins of both route definitions.
     */
    public function testPreservesBothRouteOrigins(): void
    {
        $first = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/api/weather',
            body: '',
        );

        $second = $this->tools->createStaticRoute(
            name: 'forecast.index',
            path: '/api/weather',
            body: '',
        );

        $firstOrigin = RouteOrigin::application();

        $secondOrigin = RouteOrigin::controller(
            moduleClass: WeatherModule::class,
            controllerClass: ForecastController::class,
            method: 'index',
        );

        $conflict = new RouteConflict(
            type: RouteConflictType::MethodOverlap,
            first: $first,
            second: $second,
            firstOrigin: $firstOrigin,
            secondOrigin: $secondOrigin,
        );

        $this->assertSame($first, $conflict->first);
        $this->assertSame($second, $conflict->second);
        $this->assertSame($firstOrigin, $conflict->firstOrigin);
        $this->assertSame($secondOrigin, $conflict->secondOrigin);
    }

    /**
     * Verifies that conflicts can still be created without
     * registration origin metadata.
     */
    public function testSupportsDefinitionsWithoutOrigins(): void
    {
        $first = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/weather',
            body: '',
        );

        $second = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/forecast',
            body: '',
        );

        $conflict = new RouteConflict(
            type: RouteConflictType::DuplicateName,
            first: $first,
            second: $second,
        );

        $this->assertNull($conflict->firstOrigin);
        $this->assertNull($conflict->secondOrigin);
    }
}
