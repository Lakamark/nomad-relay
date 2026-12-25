<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing;

use NomadRelay\Routing\RouteOrigin;
use NomadRelay\Routing\RouteRegistration;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests the association between route definitions
 * and their registration origins.
 */
#[CoversClass(RouteRegistration::class)]
final class RouteRegistrationTest extends TestBase
{
    /**
     * Verifies that the same route definition can be registered
     * with independent origins without losing its identity.
     */
    public function testPreservesIndependentOriginsForSameDefinition(): void
    {
        $definition = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/api/weather',
            body: '',
        );

        $applicationOrigin = RouteOrigin::application();

        $moduleOrigin = RouteOrigin::module(
            WeatherModule::class,
        );

        $applicationRegistration = new RouteRegistration(
            definition: $definition,
            origin: $applicationOrigin,
        );

        $moduleRegistration = new RouteRegistration(
            definition: $definition,
            origin: $moduleOrigin,
        );

        $this->assertSame(
            $definition,
            $applicationRegistration->definition,
        );

        $this->assertSame(
            $definition,
            $moduleRegistration->definition,
        );

        $this->assertSame(
            $applicationOrigin,
            $applicationRegistration->origin,
        );

        $this->assertSame(
            $moduleOrigin,
            $moduleRegistration->origin,
        );

        $this->assertNotSame(
            $applicationRegistration->origin,
            $moduleRegistration->origin,
        );
    }
}
