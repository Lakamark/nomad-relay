<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Kernel;

use LogicException;

/**
 * Thrown when a kernel is asked to boot while
 * its boot process is already in progress.
 */
final class KernelBootInProgressException extends LogicException
{
}
