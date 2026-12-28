<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Application;

use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Modules\ModuleRegistryView;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\CoversClass;
use ReflectionClass;

/**
 * Tests the application runtime and its shared components.
 */
#[CoversClass(ApplicationRuntime::class)]
final class ApplicationRuntimeTest extends TestBase
{
    /**
     * Verifies backward-compatible runtime construction without
     * an explicitly supplied module registry view.
     */
    public function testSupportsRuntimeConstructionWithoutModuleRegistryView(): void
    {
        $container = $this->tools->createContainer();

        $application = $this->tools->createApplication(
            container: $container,
        );

        $router = new Router(
            modules: [],
        );

        $runtime = new ApplicationRuntime(
            application: $application,
            router: $router,
        );

        $this->assertSame(
            $application,
            $runtime->application,
        );

        $this->assertSame(
            $router,
            $runtime->router,
        );

        $this->assertNull(
            $runtime->modules,
            'A runtime constructed without a registry view must not expose an artificial registry.'
        );
    }

    /**
     * Verifies that runtime references cannot be reassigned
     * and that the runtime cannot be extended.
     */
    public function testRuntimeIsFinalAndReadonly(): void
    {
        $reflection = new ReflectionClass(ApplicationRuntime::class);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isReadOnly());
    }

    /**
     * Verifies that the runtime preserves the exact read-only
     * module registry view supplied during construction.
     */
    public function testPreservesModuleRegistryView(): void
    {
        $container = $this->tools->createContainer();

        $application = $this->tools->createApplication(
            container: $container,
        );

        $router = new Router(
            modules: [],
        );

        $registry = new ModuleRegistry();

        $modules = new ModuleRegistryView($registry);

        $runtime = new ApplicationRuntime(
            application: $application,
            router: $router,
            modules: $modules,
        );

        $this->assertSame(
            $modules,
            $runtime->modules,
            'The runtime must preserve the supplied module registry view.'
        );
    }
}
