<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

use RuntimeException;

/**
 * Compares the versioned contents of an extracted package
 * with its source or existing distribution.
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
        return !$this->treesMatch($extractedTree, $distributionTree);
    }

    /**
     * Verifies that an extracted package preserves its source contents.
     *
     * @param string $sourceTree Git tree of the source package directory.
     * @param string $extractedTree Git tree of the extracted distribution.
     *
     * @throws RuntimeException When the Git trees do not match.
     */
    public function assertMatchingTrees(
        string $sourceTree,
        string $extractedTree,
    ): void {
        if (!$this->treesMatch($sourceTree, $extractedTree)) {
            throw new RuntimeException(
                'The extracted Git tree does not match the source package tree.',
            );
        }
    }

    private function treesMatch(string $first, string $second): bool
    {
        return $first === $second;
    }
}
