<?php

declare(strict_types=1);

namespace NomadRelay\Bridge;

use NomadRelay\Modules\ModuleRegistry;

/**
 * Provides read-only access to the application module registry.
 *
 * The view reflects the current registry state without exposing
 * module registration or activation management operations.
 */
final readonly class ModuleRegistryView
{
    /**
     * Creates a read-only view of the supplied module registry.
     *
     * @param ModuleRegistry $registry Application module registry.
     */
    public function __construct(
        private ModuleRegistry $registry,
    ) {
    }

    /**
     * Determines whether the specified module is currently enabled.
     *
     * @param string $id Module identifier.
     *
     * @return bool Whether the module is enabled.
     */
    public function isEnabled(string $id): bool
    {
        return $this->registry->isEnabled($id);
    }
}
