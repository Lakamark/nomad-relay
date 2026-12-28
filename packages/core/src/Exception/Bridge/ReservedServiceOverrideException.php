<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Bridge;

use InvalidArgumentException;

/**
 * Indicates that an application provider attempted to override
 * a service reserved by the application bridge.
 *
 * Only the service identifier is included in the exception
 * message to avoid exposing service configuration values.
 */
final class ReservedServiceOverrideException extends InvalidArgumentException
{
    /**
     * Creates an exception for a reserved service override attempt.
     *
     * @param string $serviceId Reserved service identifier.
     */
    public static function forService(string $serviceId): self
    {
        return new self(sprintf(
            'Application providers cannot override the reserved service "%s".',
            $serviceId,
        ));
    }
}
