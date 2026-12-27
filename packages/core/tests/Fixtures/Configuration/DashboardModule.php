<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Configuration;

use NomadRelay\Contracts\Module\ModuleInterface;

/**
 * Simulates a Community module depending on an application
 * service resolved automatically by the container.
 */
final class DashboardModule implements ModuleInterface
{
    private ?string $loadedApplicationName = null;

    /**
     * Receive the dashboard service through constructor injection.
     */
    public function __construct(
        public readonly DashboardService $dashboard,
    ) {
    }

    /**
     * Capture the configured application name during module boot.
     */
    public function load(): void
    {
        $this->loadedApplicationName = $this->dashboard->applicationName();
    }

    /**
     * Return the application name captured during module boot.
     */
    public function loadedApplicationName(): ?string
    {
        return $this->loadedApplicationName;
    }
}
