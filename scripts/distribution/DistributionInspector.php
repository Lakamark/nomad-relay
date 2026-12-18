<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

use InvalidArgumentException;
use Random\RandomException;
use RuntimeException;

/**
 * Determines the synchronization status of a package distribution.
 *
 * Inspection operates on locally available Git objects without
 * modifying branches or publishing changes.
 */
final readonly class DistributionInspector
{
    public function __construct(
        private GitRepository $repository,
        private DistributionComparator $comparator,
    ) {
    }

    /**
     * Inspects an extracted package against its distribution.
     *
     * Inspection requires a complete Git history to reliably determine
     * commit ancestry and synchronization status.
     *
     * Both commits must share a common ancestor before their contents
     * can be considered synchronized.
     *
     * Identical trees within a shared history require no update.
     * Different trees require additional ancestry checks to determine
     * the direction of synchronization.
     *
     * Each reference is resolved once to a commit identifier before
     * comparison to ensure consistent results throughout inspection.
     *
     * @param string $extractedCommit Git reference identifying the extracted package.
     * @param string $distributionCommit Git reference identifying the distribution.
     *
     * @throws InvalidArgumentException When a reference is invalid.
     * @throws RuntimeException When the repository is shallow or Git
     *                          cannot resolve references or ancestry.
     */
    public function inspect(
        string $extractedCommit,
        string $distributionCommit,
    ): DistributionStatus {
        if ($this->repository->isShallowRepository()) {
            throw new RuntimeException(
                'Cannot inspect a distribution from a shallow Git repository.',
            );
        }

        $extractedCommit = $this->repository->resolveCommit($extractedCommit);
        $distributionCommit = $this->repository->resolveCommit($distributionCommit);

        if (!$this->repository->hasCommonAncestor(
            first: $extractedCommit,
            second: $distributionCommit,
        )) {
            return DistributionStatus::Unrelated;
        }

        $extractedTree = $this->repository->resolveTree($extractedCommit);
        $distributionTree = $this->repository->resolveTree($distributionCommit);

        if (!$this->comparator->requiresUpdate(
            extractedTree: $extractedTree,
            distributionTree: $distributionTree,
        )) {
            return DistributionStatus::UpToDate;
        }

        if ($this->repository->isAncestor(
            ancestor: $distributionCommit,
            descendant: $extractedCommit,
        )) {
            return DistributionStatus::UpdateAvailable;
        }

        if ($this->repository->isAncestor(
            ancestor: $extractedCommit,
            descendant: $distributionCommit,
        )) {
            return DistributionStatus::DistributionAhead;
        }

        return DistributionStatus::Diverged;
    }

    /**
     * Inspects an extracted package against a remote distribution branch.
     *
     * @throws InvalidArgumentException When a reference, remote or branch is invalid.
     * @throws RuntimeException When the remote branch cannot be fetched
     *                          or the distribution cannot be inspected.
     * @throws RandomException
     */
    public function inspectRemote(
        string $extractedCommit,
        string $remote,
        string $branch,
    ): DistributionStatus {
        $distributionCommit = $this->repository->fetchBranch(
            remote: $remote,
            branch: $branch,
        );

        return $this->inspect(
            extractedCommit: $extractedCommit,
            distributionCommit: $distributionCommit,
        );
    }
}
