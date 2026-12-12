<?php

declare(strict_types=1);

namespace NomadRelay\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Module\InvalidModuleException;
use NomadRelay\Exception\Module\ModuleLoadException;
use Throwable;

/**
 * Manages the module instances selected for application startup.
 *
 * Preserves the order in which modules must be loaded
 * during the application boot process.
 */
final readonly class ModuleLoader
{
    /**
     * Validated module instances in boot order.
     *
     * @var list<ModuleInterface>
     */
    private array $modules;

    /**
     * Creates a loader with the selected module instances.
     *
     * @param list<mixed> $modules Modules supplied in boot order.
     *
     * @throws InvalidModuleException If an entry does not implement
     *         the module contract.
     */
    public function __construct(array $modules)
    {
        $validated = [];

        foreach ($modules as $index => $module) {
            if (!$module instanceof ModuleInterface) {
                throw new InvalidModuleException(sprintf(
                    'Module at index %s must implement %s. Received %s.',
                    $index,
                    ModuleInterface::class,
                    get_debug_type($module),
                ));
            }

            $validated[] = $module;
        }

        $this->modules = $validated;
    }

    /**
     * Returns the selected module instances in boot order.
     *
     * @return list<ModuleInterface>
     */
    public function modules(): array
    {
        return $this->modules;
    }

    /**
     * Loads the selected modules in their configured boot order.
     *
     * Stops at the first loading failure and preserves
     * the original cause for diagnostics.
     *
     * @throws ModuleLoadException If a module fails to load.
     */
    public function load(): void
    {
        foreach ($this->modules as $module) {
            try {
                $module->load();
            } catch (Throwable $cause) {
                throw new ModuleLoadException(
                    sprintf('Failed to load module "%s".', $module::class),
                    previous: $cause,
                );
            }
        }
    }
}
