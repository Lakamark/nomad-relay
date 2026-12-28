<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Bridge;

use UnexpectedValueException;

/**
 * Indicates that the dependency injection container returned
 * an incompatible application factory during bridge initialization.
 *
 * The exception message does not expose the resolved service value.
 */
final class InvalidApplicationFactoryException extends UnexpectedValueException
{
    /**
     * Creates an exception for an incompatible application factory.
     */
    public static function incompatibleInstance(): self
    {
        return new self(
            'The container must provide an ApplicationFactory instance.'
        );
    }
}
