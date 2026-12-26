<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Diagnostic;

/**
 * Provides route definitions with overlapping HTTP methods
 * for diagnostic and console integration tests.
 */
final class RouteMethodOverlapProvider
{
    /**
     * Prevents instantiation of this static data provider.
     */
    private function __construct()
    {
    }

    /**
     * Provides equivalent route paths and overlapping HTTP methods.
     *
     * @return iterable<string, array{
     *     string,
     *     list<string>,
     *     string,
     *     list<string>
     * }>
     */
    public static function overlappingRouteMethodsProvider(): iterable
    {
        yield 'identical GET routes' => [
            '/api/weather',
            ['GET'],
            '/api/weather',
            ['GET'],
        ];

        yield 'identical POST routes' => [
            '/api/weather',
            ['POST'],
            '/api/weather',
            ['POST'],
        ];

        yield 'equivalent dynamic parameters' => [
            '/api/weather/{id}',
            ['GET'],
            '/api/weather/{station}',
            ['GET'],
        ];

        yield 'multiple equivalent dynamic parameters' => [
            '/api/weather/{city}/{id}',
            ['GET'],
            '/api/weather/{location}/{station}',
            ['GET'],
        ];

        yield 'GET implicitly accepts HEAD' => [
            '/api/weather',
            ['GET'],
            '/api/weather',
            ['HEAD'],
        ];

        yield 'HEAD conflicts with GET' => [
            '/api/weather',
            ['HEAD'],
            '/api/weather',
            ['GET'],
        ];

        yield 'overlapping HTTP method lists' => [
            '/api/weather',
            ['GET', 'POST'],
            '/api/weather',
            ['POST', 'PUT'],
        ];

        yield 'unrestricted route overlaps explicit method' => [
            '/api/weather',
            [],
            '/api/weather',
            ['DELETE'],
        ];
    }
}
