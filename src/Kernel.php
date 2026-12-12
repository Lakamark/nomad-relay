<?php

declare(strict_types=1);

namespace NomadRelay;

use NomadRelay\Exception\Module\ModuleLoadException;
use NomadRelay\Modules\ModuleLoader;

/**
 * Coordinates the application boot process.
 *
 * Delegates the initialization of selected modules
 * to the module loader.
 */
final readonly class Kernel
{
    /**
     * @param ModuleLoader $moduleLoader Loader containing
     *                                   the selected modules.
     */
    public function __construct(private ModuleLoader $moduleLoader)
    {
    }

    /**
     * Boots the application by loading its selected modules.
     *
     * @throws ModuleLoadException If a module fails to load.
     */
    public function boot(): void
    {
        $this->moduleLoader->load();
    }
}
