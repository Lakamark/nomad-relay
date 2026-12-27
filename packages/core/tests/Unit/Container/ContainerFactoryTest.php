<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Container;

use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\Environment;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Container\TemperatureConverter;
use NomadRelay\Tests\Fixtures\Container\TemperatureConverterInterface;
use NomadRelay\Tests\Fixtures\Container\WeatherService;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;

use function DI\autowire;
use function DI\factory;
use function DI\get;

final class ContainerFactoryTest extends TestCase
{
    private ContainerFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factory = new ContainerFactory();
    }


    public function testContainerResolvesItselfThroughPsrContainerInterface(): void
    {
        $factory = new ContainerFactory();

        $container = $factory->create();

        $this->assertSame(
            $container,
            $container->get(ContainerInterface::class),
        );
    }

    public function testCreatesIndependentContainers(): void
    {
        $factory = new ContainerFactory();

        $first = $factory->create();
        $second = $factory->create();

        $this->assertNotSame($first, $second);

        $this->assertNotSame(
            $first->get(ModuleRegistry::class),
            $second->get(ModuleRegistry::class),
        );
    }

    public function testRegistersApplicationServiceDefinitions(): void
    {
        $converter = new TemperatureConverter();

        $factory = new ContainerFactory();

        $container = $factory->create([
            TemperatureConverterInterface::class => $converter,
        ]);

        $this->assertSame(
            $converter,
            $container->get(TemperatureConverterInterface::class),
        );
    }

    public function testSupportsServiceAliases(): void
    {
        $factory = new ContainerFactory();

        $container = $factory->create([
            TemperatureConverterInterface::class => get(
                TemperatureConverter::class,
            ),
        ]);

        $this->assertSame(
            $container->get(TemperatureConverter::class),
            $container->get(TemperatureConverterInterface::class),
        );
    }

    public function testSupportsExplicitAutowiringDefinitions(): void
    {
        $factory = new ContainerFactory();

        $container = $factory->create([
            'app.weather' => autowire(WeatherService::class),
        ]);

        $service = $container->get('app.weather');

        $this->assertInstanceOf(WeatherService::class, $service);

        $this->assertSame(
            $container->get(TemperatureConverter::class),
            $service->converter,
        );
    }

    public function testResolvesFactoryServiceOnlyOnceAndOnDemand(): void
    {
        $calls = 0;

        $factory = new ContainerFactory();

        $container = $factory->create([
            TemperatureConverterInterface::class => factory(
                static function () use (&$calls): TemperatureConverter {
                    ++$calls;

                    return new TemperatureConverter();
                },
            ),
        ]);

        $this->assertSame(0, $calls);

        $first = $container->get(TemperatureConverterInterface::class);

        $this->assertInstanceOf(TemperatureConverter::class, $first);
        $this->assertSame(1, $calls);

        $second = $container->get(TemperatureConverterInterface::class);

        $this->assertSame($first, $second);
        $this->assertSame(1, $calls);
    }

    public function testOverridesIndividualPsr17Factory(): void
    {
        $customFactory = $this->createStub(ResponseFactoryInterface::class);

        $container = $this->factory->create([
            ResponseFactoryInterface::class => $customFactory,
        ]);

        $defaultFactory = $container->get(Psr17Factory::class);

        $this->assertInstanceOf(Psr17Factory::class, $defaultFactory);

        $this->assertSame(
            $customFactory,
            $container->get(ResponseFactoryInterface::class),
        );

        $this->assertSame(
            $defaultFactory,
            $container->get(ServerRequestFactoryInterface::class),
        );

        $this->assertSame(
            $defaultFactory,
            $container->get(StreamFactoryInterface::class),
        );

        $this->assertSame(
            $defaultFactory,
            $container->get(UploadedFileFactoryInterface::class),
        );
    }

    /**
     * Ensure the container provides a default application configuration
     * when no custom configuration is supplied.
     */
    public function testProvidesDefaultApplicationConfiguration(): void
    {
        $container = $this->factory->create();

        $config = $container->get(ApplicationConfig::class);

        $this->assertInstanceOf(ApplicationConfig::class, $config);
        $this->assertSame('NomadRelay', $config->name);
        $this->assertSame(Environment::Production, $config->environment);
        $this->assertFalse($config->debug);
        $this->assertSame('America/Toronto', $config->timezone->getName());
        $this->assertSame('en', $config->locale);
    }

    /**
     * Ensure an application can provide its own validated configuration.
     */
    public function testAcceptsCustomApplicationConfiguration(): void
    {
        $config = ApplicationConfig::fromEnvironment([
            'APP_NAME' => 'NomadeHome',
            'APP_ENV' => 'local',
            'APP_DEBUG' => 'true',
            'APP_TIMEZONE' => 'Europe/Paris',
            'APP_LOCALE' => 'fr_CA',
        ]);

        $container = $this->factory->create([
            ApplicationConfig::class => $config,
        ]);

        $this->assertSame(
            $config,
            $container->get(ApplicationConfig::class)
        );
    }

    /**
     * Ensure repeated configuration requests return the same
     * immutable instance within a container.
     */
    public function testSharesApplicationConfigurationWithinContainer(): void
    {
        $container = $this->factory->create();

        $first = $container->get(ApplicationConfig::class);
        $second = $container->get(ApplicationConfig::class);

        $this->assertSame($first, $second);
    }

    /**
     * Ensure independent containers do not share their default
     * application configuration instances.
     */
    public function testIsolatesApplicationConfigurationBetweenContainers(): void
    {
        $first = $this->factory->create();
        $second = $this->factory->create();

        $this->assertNotSame(
            $first->get(ApplicationConfig::class),
            $second->get(ApplicationConfig::class)
        );
    }
}
