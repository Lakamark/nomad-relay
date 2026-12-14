<?php

declare(strict_types=1);

namespace NomadRelay\Http\Middleware;

use NomadRelay\Exception\Http\InvalidMiddlewareDefinitionException;
use Psr\Http\Server\MiddlewareInterface;

/**
 * Represents an immutable definition of a PSR-15 middleware.
 *
 * Associates a middleware instance with a validated identifier
 * and its declared origin.
 *
 * Middleware identifiers follow the vendor.name naming convention.
 *
 * The definition preserves the original middleware instance
 * without controlling its internal state or lifecycle.
 *
 * The declared origin is descriptive metadata and does not
 * establish a security or trust boundary.
 *
 *  Built-in middleware must use the reserved vendor prefix.
 *  Community middleware must use a non-reserved vendor prefix.
 */
final readonly class MiddlewareDefinition
{
    /**
     * Vendor identifier reserved for built-in middleware.
     */
    private const string RESERVED_VENDOR = 'nomadrelay';

    /**
     * Creates and validates a middleware definition.
     *
     * @param string $id Middleware identifier in `vendor.name` format.
     * @param MiddlewareInterface $middleware Middleware instance.
     * @param MiddlewareOrigin $origin Origin of the middleware.
     *
     * @throws InvalidMiddlewareDefinitionException If the identifier
     *          does not follow the required naming convention or its
     *          vendor prefix is incompatible with the declared origin.
     */
    public function __construct(
        public string $id,
        public MiddlewareInterface $middleware,
        public MiddlewareOrigin $origin,
    ) {
        if (preg_match('/\A[a-z][a-z0-9-]*\.[a-z][a-z0-9-]*\z/', $id) !== 1) {
            throw new InvalidMiddlewareDefinitionException(sprintf(
                'Invalid middleware identifier "%s". Expected vendor.name.',
                $id,
            ));
        }

        $usesReservedVendor = str_starts_with(
            $id,
            self::RESERVED_VENDOR . '.',
        );

        if ($origin === MiddlewareOrigin::Community && $usesReservedVendor) {
            throw new InvalidMiddlewareDefinitionException(sprintf(
                'Middleware identifier "%s" uses the reserved vendor prefix "%s".',
                $id,
                self::RESERVED_VENDOR,
            ));
        }

        if ($origin === MiddlewareOrigin::BuiltIn && !$usesReservedVendor) {
            throw new InvalidMiddlewareDefinitionException(sprintf(
                'Built-in middleware identifier "%s" must use the vendor prefix "%s".',
                $id,
                self::RESERVED_VENDOR,
            ));
        }
    }
}
