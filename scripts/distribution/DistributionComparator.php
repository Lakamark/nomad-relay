<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

/**
 * Compares the versioned contents of an extracted package
 * with its existing distribution.
 *
 * Git tree identifiers allow content comparison independently
 * of commit history and merge strategies.
 */
final class DistributionComparator
{
    /**
     * Determines whether the package contents have changed.
     *
     * @param string $extractedTree Git tree of the extracted package.
     * @param string $distributionTree Git tree of the current distribution.
     */
    public function requiresUpdate(
        string $extractedTree,
        string $distributionTree,
    ): bool {
        return $extractedTree !== $distributionTree;
    }
}
