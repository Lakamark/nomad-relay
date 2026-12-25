<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Application;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use NomadRelay\Tests\Fixtures\Modules\Http\StatefulHttpModule;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ContainerMockTrait;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Container\ContainerExceptionInterface;

/**
 * Tests lifecycle behavior in applications built by the factory.
 */
#[CoversClass(ApplicationFactory::class)]
final class ApplicationLifecycleTest extends TestBase
{
    use ContainerMockTrait;
    use HttpAssertionTrait;

    /**
     * @throws ContainerExceptionInterface
     */
    public function testResolvesEnabledHttpModuleOnlyOnce(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.status',
                moduleClass: AttributedHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $module = new AttributedHttpModule('Resolved module');

        $container = $this->createSingleServiceContainer(
            AttributedHttpModule::class,
            $module,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create($registry);

        $application->boot();

        $response = $application->handle(
            $this->tools->createRequest('GET', '/api/status'),
        );

        $this->assertHttpResponse($response, 200, 'Resolved module');
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testSharesModuleInstanceBetweenKernelAndRouter(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.lifecycle',
                moduleClass: StatefulHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $module = new StatefulHttpModule();

        $container = $this->createSingleServiceContainer(
            StatefulHttpModule::class,
            $module,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create($registry);

        $this->assertSame(0, $module->loadCount());

        $application->boot();

        $this->assertSame(1, $module->loadCount());

        $response = $application->handle(
            $this->tools->createRequest('GET', '/api/lifecycle'),
        );

        $this->assertHttpResponse($response, 200, '1');

        $this->assertSame(1, $module->loadCount());
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testAutomaticallyBootsKernelOnFirstRequest(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.lifecycle',
                moduleClass: StatefulHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $module = new StatefulHttpModule();

        $container = $this->createSingleServiceContainer(
            StatefulHttpModule::class,
            $module,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create($registry);

        $this->assertSame(0, $module->loadCount());

        $firstResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/lifecycle'),
        );

        $this->assertHttpResponse($firstResponse, 200, '1');

        $this->assertSame(1, $module->loadCount());

        $secondResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/lifecycle'),
        );

        $this->assertHttpResponse($secondResponse, 200, '1');

        $this->assertSame(1, $module->loadCount());
    }
}
