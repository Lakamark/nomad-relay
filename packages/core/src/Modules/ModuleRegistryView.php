<?php

declare(strict_types=1);

namespace NomadRelay\Modules;

use NomadRelay\Modules\ModuleDefinition;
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

    /**
     * Finds a registered module definition regardless of its
     * activation state.
     *
     * @param string $id Module identifier.
     *
     * @return ModuleDefinition|null The registered definition,
     *     or null if the module is unknown.
     */
    public function find(string $id): ?ModuleDefinition
    {
        return $this->registry->find($id);
    }

    /**
     * Returns all registered module definitions in declaration order,
     * including disabled modules.
     *
     * @return list<ModuleDefinition> Registered module definitions.
     */
    public function definitions(): array
    {
        return $this->registry->definitions();
    }

    /**
     * Returns currently enabled module definitions in declaration order.
     *
     * @return list<ModuleDefinition> Enabled module definitions.
     */
    public function enabledDefinitions(): array
    {
        return $this->registry->enabledDefinitions();
    }
}
