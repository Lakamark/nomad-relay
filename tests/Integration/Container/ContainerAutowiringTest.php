<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Container;

use DI\ContainerBuilder;
use DI\Definition\Exception\InvalidDefinition;
use DI\DependencyException;
use DI\NotFoundException;
use Exception;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Tests\Fixtures\Container\TemperatureConverter;
use NomadRelay\Tests\Fixtures\Container\TemperatureConverterInterface;
use NomadRelay\Tests\Fixtures\Container\WeatherModule;
use NomadRelay\Tests\Fixtures\Container\WeatherService;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function DI\autowire;
use function DI\get;

#[CoversNothing]
final class ContainerAutowiringTest extends TestCase
{
    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testResolvesContainerInterface(): void
    {
        $container = new ContainerBuilder()->build();

        $this->assertSame(
            $container,
            $container->get(ContainerInterface::class),
        );
    }

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testResolvesModuleRegistry(): void
    {
        $container = new ContainerBuilder()->build();

        $registry = $container->get(ModuleRegistry::class);

        $this->assertInstanceOf(ModuleRegistry::class, $registry);
        $this->assertSame([], $registry->definitions());
    }

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testSharesModuleRegistryInstance(): void
    {
        $container = new ContainerBuilder()->build();

        $first = $container->get(ModuleRegistry::class);
        $second = $container->get(ModuleRegistry::class);

        $this->assertSame($first, $second);
    }

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testResolvesModuleLoaderFactory(): void
    {
        $container = new ContainerBuilder()->build();

        $factory = $container->get(ModuleLoaderFactory::class);

        $this->assertInstanceOf(ModuleLoaderFactory::class, $factory);
    }

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testResolvesConsoleFactory(): void
    {
        $container = new ContainerBuilder()->build();

        $factory = $container->get(ConsoleFactory::class);

        $this->assertInstanceOf(ConsoleFactory::class, $factory);
    }

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testResolvesFileGenerator(): void
    {
        $container = new ContainerBuilder()->build();

        $generator = $container->get(FileGenerator::class);

        $this->assertInstanceOf(FileGenerator::class, $generator);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testResolvesModuleWithNestedApplicationServices(): void
    {
        $container = new ContainerBuilder()->build();

        $registry = $container->get(ModuleRegistry::class);

        $this->assertInstanceOf(ModuleRegistry::class, $registry);

        $registry->register(
            new ModuleDefinition(
                id: 'app.weather',
                moduleClass: WeatherModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $registry->enable('app.weather');

        $factory = $container->get(ModuleLoaderFactory::class);

        $this->assertInstanceOf(ModuleLoaderFactory::class, $factory);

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

    /**
     * @throws DependencyException
     * @throws Exception
     */
    public function testCannotResolveUnconfiguredApplicationInterface(): void
    {
        $container = new ContainerBuilder()->build();

        $this->expectException(InvalidDefinition::class);

        $container->get(TemperatureConverterInterface::class);
    }

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testResolvesConfiguredApplicationInterface(): void
    {
        $builder = new ContainerBuilder();

        $builder->addDefinitions([
            TemperatureConverterInterface::class => get(
                TemperatureConverter::class,
            ),
        ]);

        $container = $builder->build();

        $converter = $container->get(TemperatureConverterInterface::class);

        $this->assertInstanceOf(TemperatureConverter::class, $converter);

        $this->assertSame(
            $container->get(TemperatureConverter::class),
            $converter,
        );

        $this->assertSame(68.0, $converter->toFahrenheit(20.0));
    }

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testApplicationDefinitionsOverrideDefaultDefinitions(): void
    {
        $builder = new ContainerBuilder();

        $builder->addDefinitions([
            TemperatureConverterInterface::class => get(
                TemperatureConverter::class,
            ),
        ]);

        $customConverter = new class implements TemperatureConverterInterface {
            public function toFahrenheit(float $celsius): float
            {
                return 42.0;
            }
        };

        $builder->addDefinitions([
            TemperatureConverterInterface::class => $customConverter,
        ]);

        $container = $builder->build();

        $converter = $container->get(TemperatureConverterInterface::class);

        $this->assertSame($customConverter, $converter);
        $this->assertNotSame(
            $container->get(TemperatureConverter::class),
            $converter,
        );
    }

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function testResolvesSharedPsr17Factory(): void
    {
        $builder = new ContainerBuilder();

        $builder->addDefinitions([
            ResponseFactoryInterface::class => get(Psr17Factory::class),
            ServerRequestFactoryInterface::class => get(Psr17Factory::class),
            StreamFactoryInterface::class => get(Psr17Factory::class),
            UploadedFileFactoryInterface::class => get(Psr17Factory::class),
        ]);

        $container = $builder->build();

        $factory = $container->get(Psr17Factory::class);

        $this->assertInstanceOf(Psr17Factory::class, $factory);

        $this->assertSame(
            $factory,
            $container->get(ResponseFactoryInterface::class),
        );

        $this->assertSame(
            $factory,
            $container->get(ServerRequestFactoryInterface::class),
        );

        $this->assertSame(
            $factory,
            $container->get(StreamFactoryInterface::class),
        );

        $this->assertSame(
            $factory,
            $container->get(UploadedFileFactoryInterface::class),
        );
    }

    /**
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     * @throws DependencyException
     * @throws Exception
     */
    public function testResolvesApplicationFactoryAndHandlesRequest(): void
    {
        $builder = new ContainerBuilder();

        $builder->addDefinitions([
            ResponseFactoryInterface::class => get(Psr17Factory::class),
            ServerRequestFactoryInterface::class => get(Psr17Factory::class),
            StreamFactoryInterface::class => get(Psr17Factory::class),
            UploadedFileFactoryInterface::class => get(Psr17Factory::class),
        ]);

        $container = $builder->build();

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

    /**
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     * @throws DependencyException
     * @throws Exception
     */
    public function testApplicationUsesConfiguredLogger(): void
    {
        $logger = $this->createMock(LoggerInterface::class);

        $logger->expects($this->once())
            ->method('error');

        $builder = new ContainerBuilder();

        $builder->addDefinitions([
            ResponseFactoryInterface::class => get(Psr17Factory::class),
            ServerRequestFactoryInterface::class => get(Psr17Factory::class),
            StreamFactoryInterface::class => get(Psr17Factory::class),
            UploadedFileFactoryInterface::class => get(Psr17Factory::class),

            LoggerInterface::class => get(NullLogger::class),

            ApplicationFactory::class => autowire()
                ->constructorParameter('logger', get(LoggerInterface::class)),
        ]);

        $builder->addDefinitions([
            LoggerInterface::class => $logger,
        ]);

        $container = $builder->build();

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
}
