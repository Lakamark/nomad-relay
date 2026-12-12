<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Attribute\Routing;

use Attribute;
use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Tests\Fixtures\Attribute\Routing\RouteAttributeFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

#[CoversClass(Route::class)]
final class RouteTest extends TestCase
{
    public function testStoresRouteMetadata(): void
    {
        $route = new Route(
            name: 'app.status',
            path: '/api/status',
            methods: ['GET'],
        );

        $this->assertSame('app.status', $route->name);
        $this->assertSame('/api/status', $route->path);
        $this->assertSame(['GET'], $route->methods);
    }

    public function testIsConfiguredAsMethodAttribute(): void
    {
        $reflection = new ReflectionClass(Route::class);

        $attributes = $reflection->getAttributes(Attribute::class);

        $this->assertCount(1, $attributes);

        $attribute = $attributes[0]->newInstance();

        $this->assertSame(
            Attribute::TARGET_METHOD,
            $attribute->flags,
        );
    }

    public function testCanBeInstantiatedFromAnnotatedMethod(): void
    {
        $reflection = new ReflectionMethod(
            RouteAttributeFixture::class,
            'status',
        );

        $attributes = $reflection->getAttributes(Route::class);

        $this->assertCount(1, $attributes);

        $route = $attributes[0]->newInstance();

        $this->assertInstanceOf(Route::class, $route);
        $this->assertSame('test.status', $route->name);
        $this->assertSame('/api/status', $route->path);
        $this->assertSame(['GET'], $route->methods);
    }

    public function testIsImmutable(): void
    {
        $reflection = new ReflectionClass(Route::class);

        $this->assertTrue($reflection->isReadOnly());
    }

    public function testStoresMultipleHttpMethods(): void
    {
        $route = new Route(
            name: 'app.users',
            path: '/api/users',
            methods: ['GET', 'POST', 'PUT'],
        );

        $this->assertSame(
            ['GET', 'POST', 'PUT'],
            $route->methods,
        );
    }

    public function testAcceptsEmptyHttpMethods(): void
    {
        $route = new Route(
            name: 'app.status',
            path: '/api/status',
            methods: [],
        );

        $this->assertSame([], $route->methods);
    }
}
