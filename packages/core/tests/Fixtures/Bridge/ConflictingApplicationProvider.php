<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Bridge;

use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use NomadRelay\Modules\ModuleRegistryView;
use SensitiveParameter;

/**
 * Provides configurable service definitions to verify
 * application bridge conflict handling.
 */
final readonly class ConflictingApplicationProvider implements ApplicationProviderInterface
{
    /**
     * Creates a provider with a conflicting service definition.
     *
     * @param mixed $definition Service definition supplied to the container.
     * @param string $serviceId Identifier of the service to override.
     */
    public function __construct(
        private mixed $definition,
        private string $serviceId = ApplicationConfig::class,
    ) {
    }

    /**
     * Returns the configured service definition.
     *
     * @param array<string, string> $environment Resolved environment values.
     * @param ModuleRegistryView $modules Read-only module registry view.
     *
     * @return array<string, mixed> Conflicting service definitions.
     */
    public function register(
        #[SensitiveParameter]
        array $environment,
        ModuleRegistryView $modules,
    ): array {
        return [
            $this->serviceId => $this->definition,
        ];
    }
}
