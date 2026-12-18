<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use InvalidArgumentException;
use NomadRelay\Monorepo\Distribution\DistributionComparator;
use NomadRelay\Monorepo\Distribution\DistributionInspector;
use NomadRelay\Monorepo\Distribution\DistributionPackage;
use NomadRelay\Monorepo\Distribution\DistributionPreparer;
use NomadRelay\Monorepo\Distribution\DistributionStatus;
use NomadRelay\Monorepo\Distribution\GitRepository;
use NomadRelay\Monorepo\Distribution\PackageExtractor;
use NomadRelay\Monorepo\Tests\Support\GitRepositoryTestCase;
use RuntimeException;

final class DistributionPreparerTest extends GitRepositoryTestCase
{
    public function testPreparesBranchWhenUpdateIsAvailable(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updatePackage();

        $expectedCommit = $repository->splitSubtree(
            prefix: 'packages/core',
        );

        $preparer = $this->createPreparer($repository);

        $status = $preparer->prepare(
            package: $this->createPackage(),
            branch: 'prepare/core',
        );

        $this->assertSame(
            DistributionStatus::UpdateAvailable,
            $status,
        );

        $this->assertSame(
            $expectedCommit,
            $this->runGit('rev-parse', 'refs/heads/prepare/core'),
        );
    }

    public function testDoesNotCreateBranchWhenDistributionIsUpToDate(): void
    {
        $repository = $this->createDistributionRepository();
        $preparer = $this->createPreparer($repository);

        $status = $preparer->prepare(
            package: $this->createPackage(),
            branch: 'prepare/core',
        );

        $this->assertSame(DistributionStatus::UpToDate, $status);

        $this->assertPreparationBranchDoesNotExist();
    }

    public function testDoesNotCreateBranchWhenDistributionIsAhead(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updateDistribution();

        $preparer = $this->createPreparer($repository);

        $status = $preparer->prepare(
            package: $this->createPackage(),
            branch: 'prepare/core',
        );

        $this->assertSame(
            DistributionStatus::DistributionAhead,
            $status,
        );

        $this->assertPreparationBranchDoesNotExist();
    }

    public function testDoesNotCreateBranchWhenHistoriesHaveDiverged(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updateDistribution();
        $this->updatePackage();

        $preparer = $this->createPreparer($repository);

        $status = $preparer->prepare(
            package: $this->createPackage(),
            branch: 'prepare/core',
        );

        $this->assertSame(DistributionStatus::Diverged, $status);

        $this->assertPreparationBranchDoesNotExist();
    }

    public function testDoesNotCreateBranchWhenHistoriesAreUnrelated(): void
    {
        $repository = $this->initializePackageRepository();

        $tree = $this->runGit(
            'rev-parse',
            'HEAD:packages/core',
        );

        $unrelatedCommit = $this->runGit(
            'commit-tree',
            $tree,
            '-m',
            'Create an independent distribution history',
        );

        $this->runGit(
            'branch',
            'distribution/core',
            $unrelatedCommit,
        );

        $preparer = $this->createPreparer($repository);

        $status = $preparer->prepare(
            package: $this->createPackage(),
            branch: 'prepare/core',
        );

        $this->assertSame(DistributionStatus::Unrelated, $status);

        $this->assertPreparationBranchDoesNotExist();
    }

    public function testRejectsExistingPreparationBranch(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updatePackage();

        $originalCommit = $this->runGit('rev-parse', 'HEAD');

        $this->runGit(
            'branch',
            'prepare/core',
            $originalCommit,
        );

        $preparer = $this->createPreparer($repository);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches('/^Git command failed:/');

            $preparer->prepare(
                package: $this->createPackage(),
                branch: 'prepare/core',
            );
        } finally {
            $this->assertSame(
                $originalCommit,
                $this->runGit('rev-parse', 'refs/heads/prepare/core'),
            );
        }
    }

    public function testRejectsMissingDistributionBranch(): void
    {
        $repository = $this->initializePackageRepository();
        $preparer = $this->createPreparer($repository);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches('/^Git command failed:/');

            $preparer->prepare(
                package: $this->createPackage(
                    branch: 'missing-branch',
                ),
                branch: 'prepare/core',
            );
        } finally {
            $this->assertPreparationBranchDoesNotExist();
            $this->assertNoTemporaryFetchReferences();
        }
    }

    public function testRejectsMissingPackageDirectory(): void
    {
        $repository = $this->createDistributionRepository();
        $preparer = $this->createPreparer($repository);

        try {
            $this->expectException(RuntimeException::class);

            $preparer->prepare(
                package: $this->createPackage(
                    prefix: 'packages/missing',
                ),
                branch: 'prepare/core',
            );
        } finally {
            $this->assertPreparationBranchDoesNotExist();
        }
    }

    public function testRejectsInvalidPreparationBranchName(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updatePackage();

        $preparer = $this->createPreparer($repository);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid Git branch name.');

        $preparer->prepare(
            package: $this->createPackage(),
            branch: 'prepare/../core',
        );
    }

    public function testPreservesCurrentBranchAndHead(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updatePackage();

        $originalBranch = $this->runGit('branch', '--show-current');
        $originalHead = $this->runGit('rev-parse', 'HEAD');

        $preparer = $this->createPreparer($repository);

        $status = $preparer->prepare(
            package: $this->createPackage(),
            branch: 'prepare/core',
        );

        $this->assertSame(
            DistributionStatus::UpdateAvailable,
            $status,
        );

        $this->assertSame(
            $originalBranch,
            $this->runGit('branch', '--show-current'),
        );

        $this->assertSame(
            $originalHead,
            $this->runGit('rev-parse', 'HEAD'),
        );
    }

    public function testPreservesOriginalDistributionBranch(): void
    {
        $repository = $this->createDistributionRepository();

        $originalCommit = $this->runGit(
            'rev-parse',
            'refs/heads/distribution/core',
        );

        $this->updatePackage();

        $preparer = $this->createPreparer($repository);

        $status = $preparer->prepare(
            package: $this->createPackage(),
            branch: 'prepare/core',
        );

        $this->assertSame(
            DistributionStatus::UpdateAvailable,
            $status,
        );

        $this->assertSame(
            $originalCommit,
            $this->runGit('rev-parse', 'refs/heads/distribution/core'),
        );
    }

    public function testRemovesTemporaryFetchReferencesAfterPreparation(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updatePackage();

        $preparer = $this->createPreparer($repository);

        $status = $preparer->prepare(
            package: $this->createPackage(),
            branch: 'prepare/core',
        );

        $this->assertSame(
            DistributionStatus::UpdateAvailable,
            $status,
        );

        $this->assertNoTemporaryFetchReferences();
    }

    /**
     * Initializes a package repository with a synchronized
     * distribution branch.
     */
    private function createDistributionRepository(): GitRepository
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
     * Creates a preparer using the isolated Git repository.
     */
    private function createPreparer(
        GitRepository $repository,
    ): DistributionPreparer {
        $comparator = new DistributionComparator();

        return new DistributionPreparer(
            repository: $repository,
            extractor: new PackageExtractor(
                repository: $repository,
                comparator: $comparator,
            ),
            inspector: new DistributionInspector(
                repository: $repository,
                comparator: $comparator,
            ),
        );
    }

    /**
     * Creates an isolated package distribution definition.
     */
    private function createPackage(
        string $prefix = 'packages/core',
        string $branch = 'distribution/core',
    ): DistributionPackage {
        return new DistributionPackage(
            prefix: $prefix,
            remote: $this->directory,
            branch: $branch,
        );
    }

    /**
     * Creates a new commit in the monorepo package.
     */
    private function updatePackage(): void
    {
        $this->createFileCommit(
            'packages/core/README.md',
            'Updated monorepo package',
        );
    }

    /**
     * Creates an independent commit on the distribution branch.
     */
    private function updateDistribution(): void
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
    private function assertPreparationBranchDoesNotExist(): void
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

    /**
     * Ensures that temporary fetch references were removed.
     */
    private function assertNoTemporaryFetchReferences(): void
    {
        $this->assertSame(
            '',
            $this->runGit(
                'for-each-ref',
                '--format=%(refname)',
                'refs/nomadrelay/fetch/',
            ),
        );
    }
}
