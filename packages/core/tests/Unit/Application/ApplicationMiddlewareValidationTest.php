<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Application;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Exception\Http\InvalidMiddlewareDefinitionException;
use NomadRelay\Http\Middleware\MiddlewareOrigin;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Modules\Http\StatefulHttpModule;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ContainerMockTrait;
use NomadRelay\Tests\Support\Trait\MiddlewareMockTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Container\ContainerExceptionInterface;

/**
 * Tests middleware validation behavior in applications built by the factory.
 */
#[CoversClass(ApplicationFactory::class)]
final class ApplicationMiddlewareValidationTest extends TestBase
{
    use ContainerMockTrait;
    use MiddlewareMockTrait;

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsExternallyProvidedBuiltInMiddleware(): void
    {
        $container = $this->createUnusedContainer();

        $middleware = $this->createUnusedMiddleware();

        $definition = $this->tools->createMiddlewareDefinition(
            'nomadrelay.custom',
            $middleware,
            MiddlewareOrigin::BuiltIn,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware "nomadrelay.custom" must have a Community origin.',
        );

        $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [$definition],
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsDuplicateMiddlewareIdentifiers(): void
    {
        $container = $this->createUnusedContainer();

        $first = $this->createUnusedMiddleware();
        $second = $this->createUnusedMiddleware();

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware identifier "lakamark.custom" is already registered.',
        );

        $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [
                $this->tools->createMiddlewareDefinition(
                    'lakamark.custom',
                    $first,
                ),
                $this->tools->createMiddlewareDefinition(
                    'lakamark.custom',
                    $second,
                ),
            ],
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsAssociativeMiddlewareCollection(): void
    {
        $container = $this->createUnusedContainer();

        $middleware = $this->createUnusedMiddleware();

        $definition = $this->tools->createMiddlewareDefinition(
            'lakamark.custom',
            $middleware,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware definitions must be provided as a list.',
        );

        $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [
                'custom' => $definition,
            ],
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsInvalidMiddlewareDefinitionType(): void
    {
        $container = $this->createUnusedContainer();

        $middleware = $this->createUnusedMiddleware();

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware definition at index 0 must be an instance of MiddlewareDefinition.',
        );

        $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [$middleware],
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsInvalidMiddlewareBeforeResolvingModules(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.lifecycle',
                moduleClass: StatefulHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $container = $this->createUnusedContainer();

        $middleware = $this->createUnusedMiddleware();

        $definition = $this->tools->createMiddlewareDefinition(
            'nomadrelay.custom',
            $middleware,
            MiddlewareOrigin::BuiltIn,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware "nomadrelay.custom" must have a Community origin.',
        );

        $factory->create(
            registry: $registry,
            middlewares: [$definition],
        );
    }
}
