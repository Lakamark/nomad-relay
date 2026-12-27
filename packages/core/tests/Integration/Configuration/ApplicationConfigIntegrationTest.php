<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Configuration;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Configuration\DashboardModule;
use NomadRelay\Tests\Fixtures\Configuration\DashboardService;
use PHPUnit\Framework\TestCase;

/**
 * Verifies application configuration injection across the
 * container, application services and Community modules.
 */
final class ApplicationConfigIntegrationTest extends TestCase
{
    /**
     * Ensure application services receive the exact configuration
     * instance registered by the application.
     */
    public function testInjectsConfigurationIntoApplicationService(): void
    {
        $config = ApplicationConfig::fromEnvironment([
            'APP_NAME' => 'NomadeHome',
            'APP_ENV' => 'local',
        ]);

        $container = new ContainerFactory()->create([
            ApplicationConfig::class => $config,
        ]);

        $service = $container->get(DashboardService::class);

        $this->assertInstanceOf(DashboardService::class, $service);
        $this->assertSame($config, $service->config);
        $this->assertSame('NomadeHome', $service->applicationName());
    }

    /**
     * Ensure Community modules receive application services
     * and use their configuration during application boot.
     */
    public function testInjectsConfigurationIntoCommunityModule(): void
    {
        $config = ApplicationConfig::fromEnvironment([
            'APP_NAME' => 'NomadeHome',
            'APP_ENV' => 'local',
            'APP_DEBUG' => 'true',
            'APP_LOCALE' => 'fr_CA',
        ]);

        $container = new ContainerFactory()->create([
            ApplicationConfig::class => $config,
        ]);

        $registry = ModuleRegistry::fromDefinitions(
            [
                new ModuleDefinition(
                    'example.dashboard',
                    DashboardModule::class,
                    ModuleOrigin::Community,
                ),
            ],
            ['example.dashboard'],
        );

        $factory = $container->get(ApplicationFactory::class);

        $this->assertInstanceOf(ApplicationFactory::class, $factory);

        $runtime = $factory->createRuntime($registry);

        $runtime->application->boot();

        $module = $container->get(DashboardModule::class);

        $this->assertInstanceOf(DashboardModule::class, $module);
        $this->assertSame($config, $module->dashboard->config);
        $this->assertSame('NomadeHome', $module->loadedApplicationName());
        $this->assertSame('fr_CA', $module->dashboard->config->locale);
        $this->assertTrue($module->dashboard->config->debug);
    }
}
