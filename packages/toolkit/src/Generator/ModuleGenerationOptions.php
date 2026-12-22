<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator;

/**
 * Controls a single module generation request.
 */
final readonly class ModuleGenerationOptions
{
    public function __construct(
        public bool $dryRun = false,
    ) {
    }
}
