<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

use InvalidArgumentException;
use Random\RandomException;
use RuntimeException;

/**
 * Coordinates package extraction, distribution inspection
 * and local preparation branch creation.
 *
 * Preparation never publishes changes to a remote repository.
 */
final readonly class DistributionPreparer
{
    public function __construct(
        private GitRepository $repository,
        private PackageExtractor $extractor,
        private DistributionInspector $inspector,
    ) {
    }

    /**
     * Prepares a local branch when a distribution update is available.
     *
     * Returns the synchronization status observed before preparation.
     * Existing branches are never overwritten.
     *
     * @param DistributionPackage $package Package distribution definition.
     * @param string $branch Local preparation branch name.
     *
     * @throws InvalidArgumentException When a Git argument is invalid.
     * @throws RuntimeException When extraction, inspection or branch
     *                          creation fails.
     * @throws RandomException When a temporary reference cannot be generated.
     */
    public function prepare(
        DistributionPackage $package,
        string $branch,
    ): DistributionStatus {
        $extractedCommit = $this->extractor->extract(
            prefix: $package->prefix,
        );

        $status = $this->inspector->inspectRemote(
            extractedCommit: $extractedCommit,
            remote: $package->remote,
            branch: $package->branch,
        );

        if ($status === DistributionStatus::UpdateAvailable) {
            $this->repository->createBranch(
                branch: $branch,
                commit: $extractedCommit,
            );
        }

        return $status;
    }
}
