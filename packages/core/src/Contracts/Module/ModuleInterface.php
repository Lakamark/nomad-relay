<?php

declare(strict_types=1);

namespace NomadRelay\Contracts\Module;

/**
 * Defines the entry point for a NomadRelay module.
 *
 * Modules implementing this contract can be loaded by the
 * application kernel during the boot process.
 */
interface ModuleInterface
{
    /**
     * Initializes the module during application boot.
     *
     * Implementations should perform the initialization required
     * for the module to become operational.
     */
    public function load(): void;
}
