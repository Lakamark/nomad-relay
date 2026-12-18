<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Support;

use NomadRelay\Monorepo\Distribution\GitRepository;

/**
 * Provides shared Git fixtures for package distribution tests.
 */
abstract class DistributionTestCase extends GitRepositoryTestCase
{
    /**
     * Initializes a package repository with a synchronized
     * distribution branch.
     */
    protected function createDistributionRepository(): GitRepository
    {
        $repository = $this->initializePackageRepository();

        $distributionCommit = $repository->splitSubtree(
            prefix: 'packages/core',
        );

        $this->runGit(
            'branch',
            'distribution/core',
            $distributionCommit,
        );

        return $repository;
    }

    /**
     * Creates a new commit in the monorepo package.
     */
    protected function updatePackage(): void
    {
        $this->createFileCommit(
            'packages/core/README.md',
            'Updated monorepo package',
        );
    }

    /**
     * Creates an independent commit on the distribution branch.
     */
    protected function updateDistribution(): void
    {
        $this->runGit('switch', 'distribution/core');

        try {
            $this->createFileCommit(
                'README.md',
                'Updated distribution package',
            );
        } finally {
            $this->runGit('switch', 'main');
        }
    }

    /**
     * Ensures that no preparation branch was created.
     */
    protected function assertPreparationBranchDoesNotExist(): void
    {
        $this->assertSame(
            '',
            $this->runGit(
                'for-each-ref',
                '--format=%(refname)',
                'refs/heads/prepare/core',
            ),
        );
    }
}
