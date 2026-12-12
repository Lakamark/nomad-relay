<?php

declare(strict_types=1);

namespace NomadRelay\Kernel;

/**
 * Represents the current state of the kernel boot lifecycle.
 */
enum KernelState
{
    case Pending;
    case Booting;
    case Booted;
    case Failed;
}
