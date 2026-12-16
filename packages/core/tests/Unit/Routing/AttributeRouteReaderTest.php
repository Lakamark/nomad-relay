<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing;

use NomadRelay\Routing\AttributeRouteReader;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Tests\Fixtures\Attribute\Routing\InheritedRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\JsonResponseRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\MultipleRoutesFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\OverriddenRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\RedefinedRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\RouteAttributeFixture;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(AttributeRouteReader::class)]
final class AttributeRouteReaderTest extends TestCase
{
    /**
     * @throws ReflectionException
     */
    public function testDiscoversAnnotatedMethod(): void
    {
        $target = new RouteAttributeFixture();

        $definitions = iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );

        $this->assertCount(1, $definitions);

        $definition = $definitions[0];

        $this->assertInstanceOf(RouteDefinition::class, $definition);
        $this->assertSame('test.status', $definition->name);
        $this->assertSame('/api/status', $definition->path);
        $this->assertSame(['GET'], $definition->methods);
    }

    /**
     * @throws ReflectionException
     */
    public function testBindsHandlerToProvidedInstance(): void
    {
        $target = new RouteAttributeFixture('Custom status');

        $definitions = iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );

        $handler = $definitions[0]->handler;

        $response = $handler(
            Request::create('/api/status'),
        );

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame('Custom status', $response->getContent());
    }

    /**
     * @throws ReflectionException
     */
    public function testDiscoversMultipleAnnotatedMethods(): void
    {
        $target = new MultipleRoutesFixture();

        $definitions = iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );

        $this->assertCount(2, $definitions);

        $names = array_map(
            static fn (RouteDefinition $definition): string =>
            $definition->name,
            $definitions,
        );

        $this->assertEqualsCanonicalizing(
            ['test.users.index', 'test.users.store'],
            $names,
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testIgnoresMethodsWithoutRouteAttribute(): void
    {
        $target = new MultipleRoutesFixture();

        $definitions = iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );

        $this->assertCount(2, $definitions);

        $names = array_map(
            static fn (RouteDefinition $definition): string =>
            $definition->name,
            $definitions,
        );

        $this->assertEqualsCanonicalizing(
            ['test.users.index', 'test.users.store'],
            $names,
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsEmptyCollectionForObjectWithoutRoutes(): void
    {
        $target = new TestModule();

        $definitions = iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );

        $this->assertSame([], $definitions);
    }

    /**
     * @throws ReflectionException
     */
    public function testAcceptsHandlerReturningResponseSubclass(): void
    {
        $target = new JsonResponseRouteFixture();

        $definitions = iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );

        $this->assertCount(1, $definitions);

        $handler = $definitions[0]->handler;

        $response = $handler(
            Request::create('/api/status'),
        );

        $this->assertInstanceOf(JsonResponse::class, $response);

        $this->assertJsonStringEqualsJsonString(
            '{"status":"ok"}',
            (string) $response->getContent(),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testDiscoversInheritedRoute(): void
    {
        $target = new InheritedRouteFixture();

        $definitions = iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );

        $this->assertCount(1, $definitions);
        $this->assertSame('test.inherited', $definitions[0]->name);
        $this->assertSame('/inherited', $definitions[0]->path);

        $handler = $definitions[0]->handler;

        $response = $handler(
            Request::create('/inherited'),
        );

        $this->assertSame('Inherited route', $response->getContent());
    }

    /**
     * @throws ReflectionException
     */
    public function testDoesNotInheritRouteAttributeFromOverriddenMethod(): void
    {
        $target = new OverriddenRouteFixture();

        $definitions = iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );

        $this->assertSame([], $definitions);
    }

    /**
     * @throws ReflectionException
     */
    public function testDiscoversRedefinedRouteAttribute(): void
    {
        $target = new RedefinedRouteFixture();

        $definitions = iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );

        $this->assertCount(1, $definitions);

        $definition = $definitions[0];

        $this->assertSame('test.redefined', $definition->name);
        $this->assertSame('/redefined', $definition->path);
        $this->assertSame(['POST'], $definition->methods);

        $handler = $definition->handler;

        $response = $handler(
            Request::create('/redefined', 'POST'),
        );

        $this->assertSame('Redefined route', $response->getContent());
    }
}
