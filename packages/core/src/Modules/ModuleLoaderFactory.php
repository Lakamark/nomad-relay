<?php

declare(strict_types=1);

namespace NomadRelay\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Module\InvalidModuleException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * Creates module loaders from registered and enabled modules.
 *
 * Resolves module instances through a PSR-11 container
 * while preserving their registration order.
 */
final readonly class ModuleLoaderFactory
{
    /**
     * @param ContainerInterface $container Container used to resolve modules.
     */
    public function __construct(private ContainerInterface $container)
    {
    }

    /**
     * Creates a loader containing the enabled module instances.
     *
     * Resolves modules in registration order and validates each
     * resolved instance before continuing to the next module.
     *
     * @param ModuleRegistry $registry Registry containing module definitions
     *                                 and their activation state.
     *
     * @throws ContainerExceptionInterface If a module cannot be resolved.
     * @throws InvalidModuleException If a resolved instance does not
     *         implement the module contract.
     */
    public function create(ModuleRegistry $registry): ModuleLoader
    {
        $modules = [];

        foreach ($registry->enabledDefinitions() as $definition) {
            $module = $this->container->get($definition->moduleClass);

            if (!$module instanceof ModuleInterface) {
                throw new InvalidModuleException(sprintf(
                    'Container entry "%s" for module "%s" must implement %s. Received %s.',
                    $definition->moduleClass,
                    $definition->id,
                    ModuleInterface::class,
                    get_debug_type($module),
                ));
            }

            $modules[] = $module;
        }

        return new ModuleLoader($modules);
    }
}
