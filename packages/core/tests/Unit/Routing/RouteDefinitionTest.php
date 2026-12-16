<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing;

use NomadRelay\Routing\RouteDefinition;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(RouteDefinition::class)]
final class RouteDefinitionTest extends TestCase
{
    public function testStoresRouteDefinition(): void
    {
        $handler = static function (Request $request): Response {
            return new Response('OK');
        };

        $definition = new RouteDefinition(
            name: 'app.home',
            path: '/',
            methods: ['GET'],
            handler: $handler,
        );

        $this->assertSame('app.home', $definition->name);
        $this->assertSame('/', $definition->path);
        $this->assertSame(['GET'], $definition->methods);
        $this->assertSame($handler, $definition->handler);
    }
}
