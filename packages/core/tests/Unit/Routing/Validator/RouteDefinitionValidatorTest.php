<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Validator;

use Generator;
use LogicException;
use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Validator\RouteDefinitionValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(RouteDefinitionValidator::class)]
final class RouteDefinitionValidatorTest extends TestCase
{
    public function testRejectsDuplicateRouteNames(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.home',
                path: '/',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.home',
                path: '/dashboard',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        $this->expectException(DuplicateRouteNameException::class);
        $this->expectExceptionMessageIs(
            'Route name "app.home" is already registered.',
        );

        RouteDefinitionValidator::validateUniqueNames($definitions);
    }

    public function testStopsAtFirstDuplicateRouteName(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = static function () use ($handler): Generator {
            yield new RouteDefinition(
                name: 'weather.index',
                path: '/weather',
                methods: ['GET'],
                handler: $handler,
            );

            yield new RouteDefinition(
                name: 'weather.index',
                path: '/forecast',
                methods: ['GET'],
                handler: $handler,
            );

            throw new LogicException('Unexpected route consumption.');
        };

        $this->expectException(DuplicateRouteNameException::class);

        RouteDefinitionValidator::validateUniqueNames($definitions());
    }

    public function testStopsAtFirstHttpMethodConflict(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = static function () use ($handler): Generator {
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

            throw new LogicException('Unexpected route consumption.');
        };

        $this->expectException(ConflictingRouteException::class);

        RouteDefinitionValidator::validateMethodConflicts($definitions());
    }

    #[DoesNotPerformAssertions]
    public function testAcceptsUniqueRouteNames(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.home',
                path: '/',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.dashboard',
                path: '/dashboard',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        RouteDefinitionValidator::validateUniqueNames($definitions);
    }

    #[DoesNotPerformAssertions]
    public function testAcceptsRouteDefinitionsFromGenerator(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = static function () use ($handler): Generator {
            yield new RouteDefinition(
                name: 'app.home',
                path: '/',
                methods: ['GET'],
                handler: $handler,
            );

            yield new RouteDefinition(
                name: 'app.dashboard',
                path: '/dashboard',
                methods: ['GET'],
                handler: $handler,
            );
        };

        RouteDefinitionValidator::validateUniqueNames($definitions());
    }

    public function testRejectsDuplicateRouteNamesFromGenerator(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = static function () use ($handler): Generator {
            yield new RouteDefinition(
                name: 'app.home',
                path: '/',
                methods: ['GET'],
                handler: $handler,
            );

            yield new RouteDefinition(
                name: 'app.home',
                path: '/dashboard',
                methods: ['GET'],
                handler: $handler,
            );
        };

        $this->expectException(DuplicateRouteNameException::class);
        $this->expectExceptionMessageIs(
            'Route name "app.home" is already registered.',
        );

        RouteDefinitionValidator::validateUniqueNames($definitions());
    }

    public function testRejectsConflictingRouteMethods(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'module.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        $this->expectException(ConflictingRouteException::class);
        $this->expectExceptionMessageIs(
            'Routes "app.users.index" and "module.users.index" '
            . 'accept a common HTTP method on "/users".',
        );

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    #[DoesNotPerformAssertions]
    public function testAcceptsDistinctMethodsOnTheSamePath(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.users.create',
                path: '/users',
                methods: ['POST'],
                handler: $handler,
            ),
        ];

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    #[DoesNotPerformAssertions]
    public function testAcceptsIdenticalMethodsOnDistinctPaths(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.profiles.index',
                path: '/profiles',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    public function testRejectsOverlappingRouteMethods(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users',
                path: '/users',
                methods: ['GET', 'POST'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'module.users',
                path: '/users',
                methods: ['POST', 'PUT'],
                handler: $handler,
            ),
        ];

        $this->expectException(ConflictingRouteException::class);
        $this->expectExceptionMessageIs(
            'Routes "app.users" and "module.users" '
            . 'accept a common HTTP method on "/users".',
        );

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    #[DoesNotPerformAssertions]
    public function testAcceptsAnEmptyCollectionForMethodValidation(): void
    {
        RouteDefinitionValidator::validateMethodConflicts([]);
    }

    #[DoesNotPerformAssertions]
    public function testAcceptsNonConflictingRoutesFromGenerator(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = static function () use ($handler): Generator {
            yield new RouteDefinition(
                name: 'app.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $handler,
            );

            yield new RouteDefinition(
                name: 'app.users.create',
                path: '/users',
                methods: ['POST'],
                handler: $handler,
            );
        };

        RouteDefinitionValidator::validateMethodConflicts($definitions());
    }

    public function testRejectsConflictingRoutesFromGenerator(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = static function () use ($handler): Generator {
            yield new RouteDefinition(
                name: 'app.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $handler,
            );

            yield new RouteDefinition(
                name: 'module.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $handler,
            );
        };

        $this->expectException(ConflictingRouteException::class);
        $this->expectExceptionMessageIs(
            'Routes "app.users.index" and "module.users.index" '
            . 'accept a common HTTP method on "/users".',
        );

        RouteDefinitionValidator::validateMethodConflicts($definitions());
    }

    public function testNormalizesHttpMethodsToUppercase(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definition = new RouteDefinition(
            name: 'app.users',
            path: '/users',
            methods: ['get', 'POST', 'pUt', 'delete'],
            handler: $handler,
        );

        $this->assertSame(
            ['GET', 'POST', 'PUT', 'DELETE'],
            $definition->methods,
        );
    }

    public function testRejectsEquivalentDynamicPaths(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users.show',
                path: '/users/{id}',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'module.users.show',
                path: '/users/{userId}',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        $this->expectException(ConflictingRouteException::class);

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    public function testPreservesOriginalDynamicPaths(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $first = new RouteDefinition(
            name: 'app.users.show',
            path: '/users/{id}',
            methods: ['GET'],
            handler: $handler,
        );

        $second = new RouteDefinition(
            name: 'app.users.update',
            path: '/users/{userId}',
            methods: ['PUT'],
            handler: $handler,
        );

        RouteDefinitionValidator::validateMethodConflicts([
            $first,
            $second,
        ]);

        $this->assertSame('/users/{id}', $first->path);
        $this->assertSame('/users/{userId}', $second->path);
    }

    #[DoesNotPerformAssertions]
    public function testAcceptsDistinctMethodsOnEquivalentDynamicPaths(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users.show',
                path: '/users/{id}',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.users.update',
                path: '/users/{userId}',
                methods: ['PUT'],
                handler: $handler,
            ),
        ];

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    #[DoesNotPerformAssertions]
    #[DataProvider('distinctDynamicPathsProvider')]
    public function testAcceptsDistinctDynamicPaths(
        string $firstPath,
        string $secondPath,
    ): void {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.first',
                path: $firstPath,
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.second',
                path: $secondPath,
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    #[DataProvider('headMethodConflictsProvider')]
    public function testRejectsHeadAndGetMethodConflicts(
        string $firstMethod,
        string $secondMethod,
    ): void {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users',
                path: '/users',
                methods: [$firstMethod],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'module.users',
                path: '/users',
                methods: [$secondMethod],
                handler: $handler,
            ),
        ];

        $this->expectException(ConflictingRouteException::class);
        $this->expectExceptionMessageIs(
            'Routes "app.users" and "module.users" '
            . 'accept a common HTTP method on "/users".',
        );

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    #[DataProvider('caseInsensitiveMethodConflictsProvider')]
    public function testRejectsMethodConflictsRegardlessOfCase(
        string $firstMethod,
        string $secondMethod,
    ): void {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users',
                path: '/users',
                methods: [$firstMethod],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'module.users',
                path: '/users',
                methods: [$secondMethod],
                handler: $handler,
            ),
        ];

        $this->expectException(ConflictingRouteException::class);
        $this->expectExceptionMessageIs(
            'Routes "app.users" and "module.users" '
            . 'accept a common HTTP method on "/users".',
        );

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    /**
     * @param list<string> $firstMethods
     * @param list<string> $secondMethods
     */
    #[DataProvider('unrestrictedMethodConflictsProvider')]
    public function testRejectsUnrestrictedMethodConflicts(
        array $firstMethods,
        array $secondMethods,
    ): void {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users',
                path: '/users',
                methods: $firstMethods,
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'module.users',
                path: '/users',
                methods: $secondMethods,
                handler: $handler,
            ),
        ];

        $this->expectException(ConflictingRouteException::class);
        $this->expectExceptionMessageIs(
            'Routes "app.users" and "module.users" '
            . 'accept a common HTTP method on "/users".',
        );

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    #[DoesNotPerformAssertions]
    #[DataProvider('nonConflictingHeadMethodsProvider')]
    public function testAcceptsNonConflictingHeadMethods(
        string $firstMethod,
        string $secondMethod,
    ): void {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users',
                path: '/users',
                methods: [$firstMethod],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'module.users',
                path: '/users',
                methods: [$secondMethod],
                handler: $handler,
            ),
        ];

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    #[DataProvider('equivalentDynamicPathsProvider')]
    public function testRejectsEquivalentPathsWithMultipleParameters(
        string $firstPath,
        string $secondPath,
    ): void {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.first',
                path: $firstPath,
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.second',
                path: $secondPath,
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        $this->expectException(ConflictingRouteException::class);

        RouteDefinitionValidator::validateMethodConflicts($definitions);
    }

    /**
     * @return iterable<string, array{list<string>, list<string>}>
     */
    public static function unrestrictedMethodConflictsProvider(): iterable
    {
        yield 'first route unrestricted' => [
            [],
            ['GET'],
        ];

        yield 'second route unrestricted' => [
            ['GET'],
            [],
        ];

        yield 'both routes unrestricted' => [
            [],
            [],
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function caseInsensitiveMethodConflictsProvider(): iterable
    {
        yield 'lowercase and uppercase' => ['get', 'GET'];

        yield 'uppercase and lowercase' => ['POST', 'post'];

        yield 'mixed case' => ['Put', 'pUt'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function headMethodConflictsProvider(): iterable
    {
        yield 'GET followed by HEAD' => ['GET', 'HEAD'];

        yield 'HEAD followed by GET' => ['HEAD', 'GET'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function nonConflictingHeadMethodsProvider(): iterable
    {
        yield 'HEAD and POST' => ['HEAD', 'POST'];

        yield 'POST and HEAD' => ['POST', 'HEAD'];

        yield 'HEAD and DELETE' => ['HEAD', 'DELETE'];

        yield 'HEAD and OPTIONS' => ['HEAD', 'OPTIONS'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function distinctDynamicPathsProvider(): iterable
    {
        yield 'different prefixes' => [
            '/users/{id}',
            '/profiles/{id}',
        ];

        yield 'different suffixes' => [
            '/users/{id}/settings',
            '/users/{id}/devices',
        ];

        yield 'different path depths' => [
            '/users/{id}',
            '/users/{id}/settings',
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function equivalentDynamicPathsProvider(): iterable
    {
        yield 'two renamed parameters' => [
            '/users/{id}/devices/{deviceId}',
            '/users/{userId}/devices/{id}',
        ];

        yield 'one renamed parameter' => [
            '/users/{id}/devices/{deviceId}',
            '/users/{id}/devices/{device}',
        ];

        yield 'three renamed parameters' => [
            '/homes/{id}/rooms/{roomId}/devices/{deviceId}',
            '/homes/{home}/rooms/{room}/devices/{device}',
        ];
    }
}
