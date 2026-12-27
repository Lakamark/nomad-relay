<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Release;

/**
 * Identifies the publication channel of a release version.
 *
 * Alpha, beta and release candidate versions represent
 * prereleases preceding a stable release.
 */
enum ReleaseChannel: string
{
    case Alpha = 'alpha';

    case Beta = 'beta';

    case ReleaseCandidate = 'rc';

    case Stable = 'stable';
}
