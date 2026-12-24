<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Controller;

/**
 * Defines immutable options for a single controller
 * generation request.
 *
 * Attribute-based routing and preview mode can be enabled
 * independently or combined.
 *
 * @see ControllerGenerator
 */
final readonly class ControllerGenerationOptions
{
    /**
     * Creates a controller generation configuration.
     *
     * @param bool $dryRun Preview generation without writing files.
     * @param bool $attributes Enable attribute-based routing.
     */
    public function __construct(
        public bool $dryRun = false,
        public bool $attributes = false,
    ) {
    }
}
