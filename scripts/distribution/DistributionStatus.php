<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

/**
 * Represents the synchronization status of a package distribution.
 */
enum DistributionStatus
{
    /**
     * The distribution already contains the expected package contents.
     */
    case UpToDate;

    /**
     * The extracted package contains changes available for distribution.
     */
    case UpdateAvailable;

    /**
     * The extracted package and distribution histories have diverged
     * and require manual review.
     */
    case Diverged;

    /**
     * The distribution contains commits newer than the extraction.
     *
     * Publishing the extraction could revert existing changes.
     */
    case DistributionAhead;

    /**
     * The extracted package and distribution have no common ancestor.
     *
     * Their histories must be investigated before publication.
     */
    case Unrelated;
}
