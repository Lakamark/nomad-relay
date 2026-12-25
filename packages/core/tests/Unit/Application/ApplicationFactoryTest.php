<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Application;

use NomadRelay\Application\Application;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ContainerMockTrait;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Container\ContainerExceptionInterface;

/**
 * Tests factory behavior in applications built by the factory.
 */
#[CoversClass(ApplicationFactory::class)]
final class ApplicationFactoryTest extends TestBase
{
    use ContainerMockTrait;
    use HttpAssertionTrait;

    /**
     * @throws ContainerExceptionInterface
     */
    public function testCreatesApplicationWithEmptyModuleRegistry(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(new ModuleRegistry());

        $application->boot();

        $response = $application->handle(
            $this->tools->createRequest('GET', '/unknown'),
        );

        $this->assertJsonResponse($response, 404, '{"error":"Not found"}');
    }

    /**
     * Verifies that the factory creates an application runtime
     * containing an application and its router.
     *
     * @throws ContainerExceptionInterface
     */
    public function testCreatesRuntimeWithEmptyModuleRegistry(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $runtime = $factory->createRuntime(
            registry: new ModuleRegistry(),
        );

        $this->assertInstanceOf(
            ApplicationRuntime::class,
            $runtime,
        );

        $this->assertInstanceOf(
            Application::class,
            $runtime->application,
        );

        $this->assertInstanceOf(
            Router::class,
            $runtime->router,
        );

        $this->assertSame([], $runtime->router->routes());
    }
}
