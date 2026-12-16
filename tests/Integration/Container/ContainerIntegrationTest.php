<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Container;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Tests\Fixtures\Container\TemperatureConverter;
use NomadRelay\Tests\Fixtures\Container\WeatherModule;
use NomadRelay\Tests\Fixtures\Container\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function DI\autowire;

#[CoversNothing]
final class ContainerIntegrationTest extends TestBase
{
    /**
     * @return iterable<string, array{class-string}>
     */
    public static function autowiredServices(): iterable
    {
        yield 'module loader factory' => [ModuleLoaderFactory::class];
        yield 'console factory' => [ConsoleFactory::class];
        yield 'file generator' => [FileGenerator::class];
    }

    /**
     * @param class-string $serviceClass
     */
    #[DataProvider('autowiredServices')]
    public function testResolvesAutowiredService(string $serviceClass): void
    {
        $container = $this->tools->createContainer();

        $this->tools->resolve($container, $serviceClass);
    }

    public function testResolvesModuleRegistry(): void
    {
        $container = $this->tools->createContainer();

        $registry = $this->tools->resolve(
            $container,
            ModuleRegistry::class,
        );

        $this->assertSame([], $registry->definitions());
    }

    public function testSharesModuleRegistryInstance(): void
    {
        $container = $this->tools->createContainer();

        $first = $container->get(ModuleRegistry::class);
        $second = $container->get(ModuleRegistry::class);

        $this->assertSame($first, $second);
    }

    public function testResolvesModuleWithNestedApplicationServices(): void
    {
        $container = $this->tools->createContainer();

        $registry = $this->tools->resolve($container, ModuleRegistry::class);

        $registry->register(
            new ModuleDefinition(
                id: 'app.weather',
                moduleClass: WeatherModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $registry->enable('app.weather');

        $factory = $this->tools->resolve(
            $container,
            ModuleLoaderFactory::class,
        );

        $loader = $factory->create($registry);
        $modules = $loader->modules();

        $this->assertCount(1, $modules);
        $this->assertInstanceOf(WeatherModule::class, $modules[0]);

        $this->assertSame(
            $container->get(WeatherService::class),
            $modules[0]->weather,
        );

        $this->assertSame(
            $container->get(TemperatureConverter::class),
            $modules[0]->weather->converter,
        );

        $this->assertSame(
            68.0,
            $modules[0]->weather->converter->toFahrenheit(20.0),
        );
    }

    public function testResolvesApplicationFactoryAndHandlesRequest(): void
    {
        $container = $this->tools->createContainer();

        $factory = $container->get(ApplicationFactory::class);
        $registry = $container->get(ModuleRegistry::class);
        $requestFactory = $container->get(ServerRequestFactoryInterface::class);

        $this->assertInstanceOf(ApplicationFactory::class, $factory);
        $this->assertInstanceOf(ModuleRegistry::class, $registry);
        $this->assertInstanceOf(ServerRequestFactoryInterface::class, $requestFactory);

        $application = $factory->create($registry);

        $response = $application->handle(
            $requestFactory->createServerRequest('GET', '/'),
        );

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testApplicationUsesConfiguredLogger(): void
    {
        $logger = $this->createMock(LoggerInterface::class);

        $logger->expects($this->once())
            ->method('error');

        $container = $this->tools->createContainer([
            LoggerInterface::class => $logger,
        ]);

        $factory = $container->get(ApplicationFactory::class);
        $registry = $container->get(ModuleRegistry::class);
        $requestFactory = $container->get(ServerRequestFactoryInterface::class);

        $this->assertInstanceOf(ApplicationFactory::class, $factory);
        $this->assertInstanceOf(ModuleRegistry::class, $registry);
        $this->assertInstanceOf(ServerRequestFactoryInterface::class, $requestFactory);

        $route = new RouteDefinition(
            name: 'test.failure',
            path: '/failure',
            methods: ['GET'],
            handler: static function (Request $request): Response {
                throw new RuntimeException('Application failure.');
            },
        );

        $application = $factory->create(
            registry: $registry,
            applicationRoutes: [$route],
        );

        $response = $application->handle(
            $requestFactory->createServerRequest('GET', '/failure'),
        );

        $this->assertSame(500, $response->getStatusCode());
    }

    public function testHandlesRequestWithConfiguredApplicationModule(): void
    {
        $container = $this->tools->createContainer([
            AttributedHttpModule::class => autowire()
                ->constructorParameter('message', 'Hello NomadRelay'),
        ]);

        $factory = $container->get(ApplicationFactory::class);
        $registry = $container->get(ModuleRegistry::class);
        $requestFactory = $container->get(ServerRequestFactoryInterface::class);

        $this->assertInstanceOf(ApplicationFactory::class, $factory);
        $this->assertInstanceOf(ModuleRegistry::class, $registry);
        $this->assertInstanceOf(ServerRequestFactoryInterface::class, $requestFactory);

        $registry->register(
            new ModuleDefinition(
                id: 'app.status',
                moduleClass: AttributedHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $registry->enable('app.status');

        $application = $factory->create($registry);

        $response = $application->handle(
            $requestFactory->createServerRequest('GET', '/api/status'),
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Hello NomadRelay', (string) $response->getBody());
    }
}
