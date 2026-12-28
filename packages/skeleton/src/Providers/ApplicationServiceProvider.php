<?php

declare(strict_types=1);

namespace App\Providers;

use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use NomadRelay\Modules\ModuleRegistryView;
use SensitiveParameter;

/**
 * Registers application-specific services during initialization.
 *
 * Applications may customize this provider to register services
 * using resolved environment values and enabled modules.
 */
final readonly class ApplicationServiceProvider implements ApplicationProviderInterface
{
    /**
     * Returns application-specific service definitions.
     *
     * The default Skeleton requires no additional services.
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
        return [];
    }
}
