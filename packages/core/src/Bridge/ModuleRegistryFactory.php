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
     * @param array<string, array{
     *     class: class-string,
     *     origin: ModuleOrigin,
     *     enabled: bool
     * }> $configuration Application module configuration.
     *
     * @throws InvalidModuleDefinitionException If a module definition is invalid.
     * @throws ReflectionException If a module class cannot be reflected.
     */
    public function create(array $configuration): ModuleRegistry
    {
        $definitions = [];
        $enabledModuleIds = [];

        foreach ($configuration as $id => $module) {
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
