<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Kernel;

use LogicException;

/**
 * Thrown when an already booted kernel is asked to boot again.
 */
final class KernelAlreadyBootedException extends LogicException
{
}
