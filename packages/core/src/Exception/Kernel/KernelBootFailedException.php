<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Kernel;

use LogicException;

/**
 * Thrown when a kernel is asked to boot again
 * after a previous boot failure.
 */
final class KernelBootFailedException extends LogicException
{
}
