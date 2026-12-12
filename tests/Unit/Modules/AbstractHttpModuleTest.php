<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Exception\Routing\InvalidRouteHandlerException;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use NomadRelay\Tests\Fixtures\Modules\Http\InvalidHttpModule;
use NomadRelay\Tests\Fixtures\Modules\Http\TestHttpModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(AbstractHttpModule::class)]
final class AbstractHttpModuleTest extends TestCase
{
    public function testImplementsModuleContracts(): void
    {
        $module = new TestHttpModule();

        $this->assertInstanceOf(ModuleInterface::class, $module);
        $this->assertInstanceOf(RoutesProviderInterface::class, $module);
    }

    /**
     * Ensures that the default module initialization
     * completes without throwing an exception.
     */
    #[DoesNotPerformAssertions]
    public function testLoadsWithoutInitialization(): void
    {
        $module = new TestHttpModule();

        $module->load();
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsEmptyCollectionWhenNoRoutesAreDeclared(): void
    {
        $module = new TestHttpModule();

        $definitions = iterator_to_array(
            $module->routes(),
            false,
        );

        $this->assertSame([], $definitions);
    }

    /**
     * @throws ReflectionException
     */
    public function testDiscoversAttributedRoutes(): void
    {
        $module = new AttributedHttpModule();

        $definitions = iterator_to_array(
            $module->routes(),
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
    public function testBindsRouteHandlerToModuleInstance(): void
    {
        $module = new AttributedHttpModule('Custom module status');

        $definitions = iterator_to_array(
            $module->routes(),
            false,
        );

        $this->assertCount(1, $definitions);

        $handler = $definitions[0]->handler;

        $response = $handler(
            Request::create('/api/status'),
        );

        $this->assertSame(
            'Custom module status',
            $response->getContent(),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testPropagatesInvalidRouteHandlerException(): void
    {
        $module = new InvalidHttpModule();

        $this->expectException(InvalidRouteHandlerException::class);

        $this->expectExceptionMessageIs(sprintf(
            'Route handler "%s::endpoint" must not be static.',
            InvalidHttpModule::class,
        ));

        iterator_to_array(
            $module->routes(),
            false,
        );
    }
}
