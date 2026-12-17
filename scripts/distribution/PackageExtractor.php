<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

use InvalidArgumentException;
use RuntimeException;

/**
 * Coordinates package extraction from the development monorepo.
 *
 * The source revision is resolved before extraction to ensure
 * that all operations use the same repository snapshot.
 *
 * The extracted package contents are verified against the source
 * directory before the resulting commit is returned.
 */
final readonly class PackageExtractor
{
    public function __construct(
        private GitRepository $repository,
        private DistributionComparator $comparator,
    ) {
    }

    /**
     * Extracts and verifies a package at a specific Git revision.
     *
     * No distribution branch is created or published.
     *
     * @param string $prefix Repository-relative package directory.
     * @param string $reference Git reference identifying the source revision.
     *
     * @return string Full commit identifier of the verified extraction.
     *
     * @throws InvalidArgumentException When the prefix or reference
     *                                  is invalid.
     * @throws RuntimeException When extraction or integrity
     *                          verification fails.
     */
    public function extract(
        string $prefix,
        string $reference = 'HEAD',
    ): string {
        $sourceCommit = $this->repository->resolveCommit($reference);

        $sourceTree = $this->repository->resolveSubtree(
            reference: $sourceCommit,
            prefix: $prefix,
        );

        $extractedCommit = $this->repository->splitSubtree(
            prefix: $prefix,
            reference: $sourceCommit,
        );

        $extractedTree = $this->repository->resolveTree($extractedCommit);

        $this->comparator->assertMatchingTrees(
            sourceTree: $sourceTree,
            extractedTree: $extractedTree,
        );

        return $extractedCommit;
    }
}
