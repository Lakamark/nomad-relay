<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Bridge;

use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use NomadRelay\Modules\ModuleRegistryView;
use NomadRelay\Tests\Fixtures\Configuration\DashboardModule;
use NomadRelay\Tests\Fixtures\Configuration\DashboardService;
use SensitiveParameter;

/**
 * Captures the dashboard module constructed through dependency
 * injection for application bridge integration tests.
 */
final class DashboardApplicationProvider implements ApplicationProviderInterface
{
    private ?DashboardModule $module = null;

    /**
     * Registers the dashboard module while allowing the container
     * to resolve its application service.
     *
     * @param array<string, string> $environment Resolved environment values.
     * @param ModuleRegistryView $modules Read-only module registry view.
     *
     * @return array<string, mixed> Application service definitions.
     */
    public function register(
        #[SensitiveParameter]
        array $environment,
        ModuleRegistryView $modules,
    ): array {
        return [
            DashboardModule::class => function (
                DashboardService $dashboard,
            ): DashboardModule {
                $this->module = new DashboardModule($dashboard);

                return $this->module;
            },
        ];
    }

    /**
     * Returns the module instantiated by the application container.
     */
    public function module(): ?DashboardModule
    {
        return $this->module;
    }
}
