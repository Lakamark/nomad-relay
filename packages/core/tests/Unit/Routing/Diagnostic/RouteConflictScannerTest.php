<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Diagnostic;

use Generator;
use LogicException;
use NomadRelay\Routing\Diagnostic\RouteConflictScanner;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Routing\RouteOrigin;
use NomadRelay\Routing\RouteRegistration;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(RouteConflictScanner::class)]
final class RouteConflictScannerTest extends TestBase
{
    /**
     * Verifies that filtering restricts the reported conflict type.
     */
    #[DataProvider('conflictTypeProvider')]
    public function testFiltersConflictsByType(
        RouteConflictType $type,
    ): void {
        $definitions = [
            $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/weather',
                body: '',
            ),
            $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/weather',
                body: '',
            ),
        ];

        $conflicts = iterator_to_array(
            RouteConflictScanner::scan($definitions, $type),
            false,
        );

        $this->assertCount(1, $conflicts);
        $this->assertSame($type, $conflicts[0]->type);
        $this->assertSame($definitions[0], $conflicts[0]->first);
        $this->assertSame($definitions[1], $conflicts[0]->second);
    }

    /**
     * Provides supported route conflict categories.
     *
     * @return iterable<string, array{RouteConflictType}>
     */
    public static function conflictTypeProvider(): iterable
    {
        yield 'duplicate route name' => [
            RouteConflictType::DuplicateName,
        ];

        yield 'overlapping HTTP methods' => [
            RouteConflictType::MethodOverlap,
        ];
    }

    /**
     * Verifies that creating a scanner does not immediately
     * consume the supplied route definitions.
     */
    public function testDefersRouteConsumptionUntilIteration(): void
    {
        $definitions = static function (): Generator {
            yield throw new LogicException('Route consumption started.');
        };

        $scanner = RouteConflictScanner::scan($definitions());

        $this->assertInstanceOf(Generator::class, $scanner);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('Route consumption started.');

        iterator_to_array($scanner, false);
    }

    /**
     * Verifies that consumers can stop after the first conflict
     * without consuming subsequent route definitions.
     */
    public function testAllowsStoppingAfterFirstConflict(): void
    {
        $definitions = function (): Generator {
            yield $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/weather',
                body: '',
            );

            yield $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/forecast',
                body: '',
            );

            throw new LogicException('Unexpected route consumption.');
        };

        $scanner = RouteConflictScanner::scan($definitions());

        foreach ($scanner as $conflict) {
            $this->assertSame(
                RouteConflictType::DuplicateName,
                $conflict->type,
            );

            return;
        }

        $this->fail('Expected a duplicate route name conflict.');
    }

    /**
     * Verifies that independent registration origins are preserved
     * when the same route definition is registered multiple times.
     */
    public function testPreservesRegistrationOrigins(): void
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

        $registrations = [
            new RouteRegistration(
                definition: $definition,
                origin: $applicationOrigin,
            ),
            new RouteRegistration(
                definition: $definition,
                origin: $moduleOrigin,
            ),
        ];

        $conflicts = iterator_to_array(
            RouteConflictScanner::scan($registrations),
            false,
        );

        $this->assertCount(2, $conflicts);

        $this->assertSame(
            RouteConflictType::DuplicateName,
            $conflicts[0]->type,
        );

        $this->assertSame(
            RouteConflictType::MethodOverlap,
            $conflicts[1]->type,
        );

        foreach ($conflicts as $conflict) {
            $this->assertSame($definition, $conflict->first);
            $this->assertSame($definition, $conflict->second);

            $this->assertSame(
                $applicationOrigin,
                $conflict->firstOrigin,
            );

            $this->assertSame(
                $moduleOrigin,
                $conflict->secondOrigin,
            );
        }
    }

    /**
     * Verifies that a standalone definition can conflict
     * with a registration carrying origin metadata.
     */
    public function testPreservesOnlySecondRegistrationOrigin(): void
    {
        $first = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/weather',
            body: '',
        );

        $second = $this->tools->createStaticRoute(
            name: 'forecast.index',
            path: '/weather',
            body: '',
        );

        $origin = RouteOrigin::module(WeatherModule::class);

        $conflicts = iterator_to_array(
            RouteConflictScanner::scan([
                $first,
                new RouteRegistration($second, $origin),
            ]),
            false,
        );

        $this->assertCount(1, $conflicts);

        $conflict = $conflicts[0];

        $this->assertSame(RouteConflictType::MethodOverlap, $conflict->type);
        $this->assertSame($first, $conflict->first);
        $this->assertSame($second, $conflict->second);
        $this->assertNull($conflict->firstOrigin);
        $this->assertSame($origin, $conflict->secondOrigin);
    }

    /**
     * Verifies that registration metadata is preserved
     * when the conflicting route has no origin.
     */
    public function testPreservesOnlyFirstRegistrationOrigin(): void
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

        $origin = RouteOrigin::application();

        $conflicts = iterator_to_array(
            RouteConflictScanner::scan([
                new RouteRegistration($first, $origin),
                $second,
            ]),
            false,
        );

        $this->assertCount(1, $conflicts);

        $conflict = $conflicts[0];

        $this->assertSame(RouteConflictType::DuplicateName, $conflict->type);
        $this->assertSame($first, $conflict->first);
        $this->assertSame($second, $conflict->second);
        $this->assertSame($origin, $conflict->firstOrigin);
        $this->assertNull($conflict->secondOrigin);
    }
}
