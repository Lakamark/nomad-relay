<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Diagnostic;

use Generator;
use NomadRelay\Routing\Diagnostic\RouteConflictDetector;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Routing\RouteDefinition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests route conflict detection independently of the router.
 */
final class RouteConflictDetectorTest extends TestCase
{
    /**
     * Verifies that independent conflicts are reported
     * during a single inspection.
     */
    public function testDetectsMultipleRouteConflicts(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'weather.index',
                path: '/api/weather',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'weather.index',
                path: '/api/forecast',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'climate.index',
                path: '/api/weather',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        $detector = new RouteConflictDetector();

        $conflicts = $detector->detect($definitions);

        $this->assertCount(2, $conflicts);

        $this->assertSame(
            RouteConflictType::DuplicateName,
            $conflicts[0]->type,
        );

        $this->assertSame(
            RouteConflictType::MethodOverlap,
            $conflicts[1]->type,
        );

        $this->assertSame($definitions[0], $conflicts[0]->first);
        $this->assertSame($definitions[1], $conflicts[0]->second);

        $this->assertSame($definitions[0], $conflicts[1]->first);
        $this->assertSame($definitions[2], $conflicts[1]->second);
    }

    /**
     * Verifies that every conflicting route pair is reported.
     */
    public function testReportsEveryConflictingRoutePair(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [];

        foreach (['weather', 'forecast', 'climate'] as $name) {
            $definitions[] = new RouteDefinition(
                name: $name . '.index',
                path: '/api/weather',
                methods: ['GET'],
                handler: $handler,
            );
        }

        $conflicts = new RouteConflictDetector()->detect($definitions);

        $this->assertCount(3, $conflicts);

        $this->assertSame($definitions[0], $conflicts[0]->first);
        $this->assertSame($definitions[1], $conflicts[0]->second);

        $this->assertSame($definitions[0], $conflicts[1]->first);
        $this->assertSame($definitions[2], $conflicts[1]->second);

        $this->assertSame($definitions[1], $conflicts[2]->first);
        $this->assertSame($definitions[2], $conflicts[2]->second);
    }

    /**
     * Verifies that route definitions can be consumed
     * from a single-pass generator.
     */
    public function testAcceptsSinglePassGenerator(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = (static function () use ($handler): Generator {
            yield new RouteDefinition(
                name: 'weather.index',
                path: '/weather',
                methods: ['GET'],
                handler: $handler,
            );

            yield new RouteDefinition(
                name: 'forecast.index',
                path: '/weather',
                methods: ['GET'],
                handler: $handler,
            );
        })();

        $conflicts = new RouteConflictDetector()->detect($definitions);

        $this->assertCount(1, $conflicts);

        $this->assertSame(
            RouteConflictType::MethodOverlap,
            $conflicts[0]->type,
        );
    }

    /**
     * Verifies that an empty route collection is valid.
     */
    public function testAcceptsEmptyRouteCollection(): void
    {
        $this->assertSame([], new RouteConflictDetector()->detect([]));
    }

    /**
     * Verifies that different HTTP methods can share a path.
     */
    public function testAcceptsNonConflictingRoutes(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'weather.index',
                path: '/api/weather',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'weather.create',
                path: '/api/weather',
                methods: ['POST'],
                handler: $handler,
            ),
        ];

        $this->assertSame([], new RouteConflictDetector()->detect($definitions));
    }

    /**
     * Verifies that a route pair can produce multiple conflict types.
     */
    public function testReportsMultipleConflictsForSameRoutePair(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'weather.index',
                path: '/api/weather',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'weather.index',
                path: '/api/weather',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        $conflicts = new RouteConflictDetector()->detect($definitions);

        $this->assertCount(2, $conflicts);

        $this->assertSame(
            RouteConflictType::DuplicateName,
            $conflicts[0]->type,
        );

        $this->assertSame(
            RouteConflictType::MethodOverlap,
            $conflicts[1]->type,
        );
    }

    /**
     * Verifies route conflict detection across HTTP methods
     * and dynamic route paths.
     *
     * @param list<string> $firstMethods
     * @param list<string> $secondMethods
     */
    #[DataProvider('routeConflictProvider')]
    public function testDetectsHttpMethodConflicts(
        string $firstPath,
        array $firstMethods,
        string $secondPath,
        array $secondMethods,
        bool $expectedConflict,
    ): void {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'first.index',
                path: $firstPath,
                methods: $firstMethods,
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'second.index',
                path: $secondPath,
                methods: $secondMethods,
                handler: $handler,
            ),
        ];

        $conflicts = new RouteConflictDetector()->detect($definitions);

        $this->assertCount($expectedConflict ? 1 : 0, $conflicts);

        if ($expectedConflict) {
            $this->assertSame(
                RouteConflictType::MethodOverlap,
                $conflicts[0]->type,
            );

            $this->assertSame($definitions[0], $conflicts[0]->first);
            $this->assertSame($definitions[1], $conflicts[0]->second);
        }
    }

    /**
     * Provides HTTP method and path comparison scenarios.
     *
     * @return iterable<string, array{
     *     string,
     *     list<string>,
     *     string,
     *     list<string>,
     *     bool
     * }>
     */
    public static function routeConflictProvider(): iterable
    {
        yield 'identical GET routes' => [
            '/weather', ['GET'],
            '/weather', ['GET'],
            true,
        ];

        yield 'GET implicitly accepts HEAD' => [
            '/weather', ['GET'],
            '/weather', ['HEAD'],
            true,
        ];

        yield 'HEAD conflicts with GET' => [
            '/weather', ['HEAD'],
            '/weather', ['GET'],
            true,
        ];

        yield 'unrestricted first route' => [
            '/weather', [],
            '/weather', ['POST'],
            true,
        ];

        yield 'unrestricted second route' => [
            '/weather', ['DELETE'],
            '/weather', [],
            true,
        ];

        yield 'both routes unrestricted' => [
            '/weather', [],
            '/weather', [],
            true,
        ];

        yield 'overlapping method lists' => [
            '/weather', ['GET', 'POST'],
            '/weather', ['POST', 'PUT'],
            true,
        ];

        yield 'equivalent dynamic parameters' => [
            '/weather/{id}', ['GET'],
            '/weather/{station}', ['GET'],
            true,
        ];

        yield 'multiple equivalent dynamic parameters' => [
            '/weather/{city}/{id}', ['GET'],
            '/weather/{location}/{station}', ['GET'],
            true,
        ];

        yield 'case insensitive HTTP methods' => [
            '/weather', ['get'],
            '/weather', ['GET'],
            true,
        ];

        yield 'different HTTP methods' => [
            '/weather', ['GET'],
            '/weather', ['POST'],
            false,
        ];

        yield 'different static paths' => [
            '/weather', ['GET'],
            '/forecast', ['GET'],
            false,
        ];

        yield 'different dynamic path prefixes' => [
            '/weather/{id}', ['GET'],
            '/forecast/{id}', ['GET'],
            false,
        ];

        yield 'equivalent paths with different methods' => [
            '/weather/{id}', ['GET'],
            '/weather/{station}', ['DELETE'],
            false,
        ];
    }
}
