<?php

declare(strict_types=1);

use NomadRelay\Monorepo\Distribution\DistributionPackage;

/**
 * Defines the packages distributed from the NomadRelay monorepo.
 *
 * Each package identifier maps to its source directory,
 * distribution repository and target branch.
 */
return [
    'core' => new DistributionPackage(
        prefix: 'packages/core',
        remote: 'https://github.com/Lakamark/nomad-relay-core.git',
        branch: 'main',
    ),
];
