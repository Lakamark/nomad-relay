<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Application;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Provides ready-to-use application factories for tests.
 */
final readonly class ApplicationFactoryFixture
{
    public function __construct(
        private Psr17Factory $httpFactory = new Psr17Factory(),
    ) {
    }

    public function create(
        ContainerInterface $container,
        LoggerInterface $logger = new NullLogger(),
    ): ApplicationFactory {
        return new ApplicationFactory(
            new ModuleLoaderFactory($container),
            $this->httpFactory,
            $this->httpFactory,
            $this->httpFactory,
            $this->httpFactory,
            $logger,
            new ControllerRouteProvider(
                new ControllerDiscovery(),
                new ControllerResolver($container),
            ),
        );
    }

    public function httpFactory(): Psr17Factory
    {
        return $this->httpFactory;
    }
}
