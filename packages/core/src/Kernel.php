<?php

declare(strict_types=1);

namespace NomadRelay;

use NomadRelay\Exception\Kernel\KernelAlreadyBootedException;
use NomadRelay\Exception\Kernel\KernelBootFailedException;
use NomadRelay\Exception\Kernel\KernelBootInProgressException;
use NomadRelay\Exception\Module\ModuleLoadException;
use NomadRelay\Kernel\KernelState;
use NomadRelay\Modules\ModuleLoader;

/**
 * Coordinates the application boot process.
 *
 * Delegates the initialization of selected modules
 * to the module loader.
 */
final class Kernel
{
    /**
     * Current state of the kernel boot lifecycle.
     */
    private KernelState $state = KernelState::Pending;

    /**
     * @param ModuleLoader $moduleLoader Loader containing
     *                                   the selected modules.
     */
    public function __construct(
        private readonly ModuleLoader $moduleLoader
    ) {
    }

    /**
     * Boots the application by loading its selected modules.
     *
     * A failed boot attempt permanently prevents this kernel
     * instance from being booted again.
     *
     * @throws KernelAlreadyBootedException If the kernel has already booted.
     * @throws KernelBootInProgressException If the kernel is currently booting.
     * @throws KernelBootFailedException If a previous boot attempt failed.
     * @throws ModuleLoadException If a module fails to load.
     */
    public function boot(): void
    {
        if ($this->state === KernelState::Booted) {
            throw new KernelAlreadyBootedException(
                'The kernel is already booted.',
            );
        }

        if ($this->state === KernelState::Booting) {
            throw new KernelBootInProgressException(
                'The kernel is already booting.',
            );
        }

        if ($this->state === KernelState::Failed) {
            throw new KernelBootFailedException(
                'The kernel cannot boot again after a previous boot failure.',
            );
        }

        $this->state = KernelState::Booting;

        try {
            $this->moduleLoader->load();
        } catch (ModuleLoadException $exception) {
            $this->state = KernelState::Failed;

            throw $exception;
        }

        $this->state = KernelState::Booted;
    }

    /**
     * Determines whether the kernel has successfully booted.
     */
    public function isBooted(): bool
    {
        return $this->state === KernelState::Booted;
    }

    /**
     * Returns the current state of the kernel boot lifecycle.
     */
    public function state(): KernelState
    {
        return $this->state;
    }
}
