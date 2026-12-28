<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Fixtures\Modules;

use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Contracts\Module\ModuleInterface;

/**
 * Captures the application configuration injected into a
 * community module during application boot.
 *
 * This fixture is exclusively intended for standalone
 * Skeleton integration tests.
 */
final class EnvironmentProbeModule implements ModuleInterface
{
    public static ?ApplicationConfig $loadedConfig = null;

    /**
     * Receive the application configuration through
     * constructor dependency injection.
     */
    public function __construct(
        private readonly ApplicationConfig $config,
    ) {
    }

    /**
     * Record the configuration received during module loading.
     */
    public function load(): void
    {
        self::$loadedConfig = $this->config;
    }
}
