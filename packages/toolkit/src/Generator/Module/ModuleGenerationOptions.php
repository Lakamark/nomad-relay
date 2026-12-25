<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Module;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;

/**
 * Defines immutable options for a single module generation request.
 *
 * Standard modules implement the Core module contract directly.
 * HTTP-enabled modules additionally support route registration.
 *
 * Attribute-based routing is optional and requires HTTP generation.
 * When enabled, the generated module extends AbstractHttpModule
 * to inherit attribute-based route discovery.
 *
 * Dry-run mode can be combined with any valid generation option.
 *
 * @see ModuleGenerator
 */
final readonly class ModuleGenerationOptions
{
    /**
     * Creates a validated module generation configuration.
     *
     * @param bool $dryRun Preview generation without writing files.
     * @param bool $http Enable HTTP module generation.
     * @param bool $attributes Enable attribute-based route discovery.
     *
     * @throws InvalidGenerationArgumentException If attribute-based
     *         routing is requested without HTTP module generation.
     */
    public function __construct(
        public bool $dryRun = false,
        public bool $http = false,
        public bool $attributes = false,
    ) {
        if ($this->attributes && !$this->http) {
            throw new InvalidGenerationArgumentException(
                'Attribute-based routing requires HTTP module generation.',
            );
        }
    }
}
