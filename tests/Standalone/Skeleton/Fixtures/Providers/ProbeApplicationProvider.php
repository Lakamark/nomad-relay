<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Fixtures\Providers;

use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use NomadRelay\Modules\ModuleRegistryView;
use SensitiveParameter;

/**
 * Records application provider invocations during isolated
 * Skeleton bootstrap integration tests.
 */
final class ProbeApplicationProvider implements ApplicationProviderInterface
{
    /**
     * Application settings observed during service registration.
     *
     * @var list<array{
     *     name: string|null,
     *     enabled: bool
     * }>
     */
    public static array $calls = [];

    /**
     * Capture selected environment values and module activation
     * state without retaining the complete environment.
     *
     * @param array<string, string> $environment Resolved environment.
     * @param ModuleRegistryView $modules Read-only module registry.
     *
     * @return array<string, mixed>
     */
    public function register(
        #[SensitiveParameter]
        array $environment,
        ModuleRegistryView $modules,
    ): array {
        self::$calls[] = [
            'name' => $environment['APP_NAME'] ?? null,
            'enabled' => $modules->isEnabled('nomadrelay.status'),
        ];

        return [];
    }
}
