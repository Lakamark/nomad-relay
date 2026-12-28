<?php

declare(strict_types=1);

namespace NomadRelay\Bridge;

use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use ReflectionException;

/**
 * Creates a module registry from application configuration.
 *
 * Module identifier and implementation validation are delegated
 * to the existing module definition and registry components.
 *
 * @internal
 */
final readonly class ModuleRegistryFactory
{
    /**
     * Builds a registry from configured module definitions
     * and their initial activation states.
     *
     * Disabled modules remain registered and available
     * for inspection.
     *
     * @param array<array-key, mixed> $configuration Application module configuration.
     *
     * @throws InvalidModuleDefinitionException If the configuration
     *     structure or a module definition is invalid.
     * @throws ReflectionException If a module class cannot be reflected.
     */
    public function create(array $configuration): ModuleRegistry
    {
        $definitions = [];
        $enabledModuleIds = [];

        foreach ($configuration as $id => $module) {
            if (!is_string($id)) {
                throw InvalidModuleDefinitionException::invalidIdentifierType();
            }

            if (!is_array($module)) {
                throw InvalidModuleDefinitionException::invalidConfiguration($id);
            }

            if (!is_string($module['class'] ?? null)) {
                throw InvalidModuleDefinitionException::invalidClassName($id);
            }

            if (!(($module['origin'] ?? null) instanceof ModuleOrigin)) {
                throw InvalidModuleDefinitionException::invalidOrigin($id);
            }

            if (!is_bool($module['enabled'] ?? null)) {
                throw InvalidModuleDefinitionException::invalidEnabledFlag($id);
            }

            $definitions[] = new ModuleDefinition(
                id: $id,
                moduleClass: $module['class'],
                origin: $module['origin'],
            );

            if ($module['enabled']) {
                $enabledModuleIds[] = $id;
            }
        }

        return ModuleRegistry::fromDefinitions(
            $definitions,
            $enabledModuleIds,
        );
    }
}
