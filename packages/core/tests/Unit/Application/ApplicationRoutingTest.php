<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Application;

use NomadRelay\Application\Application;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ContainerMockTrait;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Container\ContainerExceptionInterface;

/**
 * Tests routing behavior in applications built by the factory.
 */
#[CoversClass(ApplicationFactory::class)]
final class ApplicationRoutingTest extends TestBase
{
    use ContainerMockTrait;
    use HttpAssertionTrait;

    /**
     * @throws ContainerExceptionInterface
     */
    public function testSupportsApplicationRoutes(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $route = $this->tools->createStaticRoute(
            name: 'application.home',
            path: '/',
            body: 'Application home',
        );

        $application = $factory->create(
            registry: new ModuleRegistry(),
            applicationRoutes: [$route],
        );

        $response = $application->handle(
            $this->tools->createRequest('GET', '/'),
        );

        $this->assertHttpResponse($response, 200, 'Application home');
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testSupportsApplicationAndModuleRoutesTogether(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.status',
                moduleClass: AttributedHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $module = new AttributedHttpModule('Module status');

        $container = $this->createSingleServiceContainer(
            AttributedHttpModule::class,
            $module,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $route = $this->tools->createStaticRoute(
            name: 'application.home',
            path: '/',
            body: 'Application home',
        );

        $application = $factory->create(
            registry: $registry,
            applicationRoutes: [$route],
        );

        $homeResponse = $application->handle(
            $this->tools->createRequest('GET', '/'),
        );

        $statusResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/status'),
        );

        $this->assertHttpResponse($homeResponse, 200, 'Application home');

        $this->assertHttpResponse($statusResponse, 200, 'Module status');
    }
}
