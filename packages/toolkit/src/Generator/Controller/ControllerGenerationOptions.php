<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Controller;

/**
 * Defines immutable options for a single controller
 * generation request.
 */
final readonly class ControllerGenerationOptions
{
    /**
     * Creates a controller generation configuration.
     *
     * @param bool $dryRun Preview generation without writing files.
     */
    public function __construct(
        public bool $dryRun = false,
    ) {
    }
}
