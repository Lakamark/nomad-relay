<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Configuration;

use NomadRelay\Configuration\ApplicationConfig;

/**
 * Simulates an application service consuming the shared
 * application configuration through constructor injection.
 */
final readonly class DashboardService
{
    /**
     * Receive the application configuration from the container.
     */
    public function __construct(
        public ApplicationConfig $config,
    ) {
    }

    /**
     * Return the configured application name.
     */
    public function applicationName(): string
    {
        return $this->config->name;
    }
}
