<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Bridge;

use NomadRelay\Modules\ModuleRegistryView;
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use SensitiveParameter;

/**
 * Provides a conflicting application configuration to verify
 * reserved service protection during bridge initialization.
 */
final readonly class ConflictingApplicationProvider implements ApplicationProviderInterface
{
    /**
     * Creates a provider with a configurable conflicting definition.
     *
     * @param mixed $definition Value assigned to the reserved service.
     */
    public function __construct(
        private mixed $definition,
    ) {
    }

    /**
     * Attempts to replace the application configuration
     * resolved by the bridge.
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
            ApplicationConfig::class => $this->definition,
        ];
    }
}
