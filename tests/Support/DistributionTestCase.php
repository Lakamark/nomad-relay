<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Support;

use NomadRelay\Monorepo\Distribution\GitRepository;
use RuntimeException;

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
        // Cache only the initial history. Each test owns its refs, index and files.
        /** @var array{bundle: string, main: string, distribution: string}|null $fixture */
        static $fixture = null;

        $bundle = $this->directory . '/.git/fixture.bundle';

        if ($fixture !== null) {
            $this->initializeRepository();

            if (file_put_contents($bundle, $fixture['bundle']) !== strlen($fixture['bundle'])) {
                throw new RuntimeException('Unable to restore the distribution fixture bundle.');
            }

            $this->runGit('bundle', 'unbundle', $bundle);
            $this->runGit('switch', '-c', 'main', $fixture['main']);
            $this->runGit('branch', 'distribution/core', $fixture['distribution']);

            return new GitRepository($this->directory);
        }

        $repository = $this->initializePackageRepository();

        $distributionCommit = $repository->splitSubtree(
            prefix: 'packages/core',
        );

        $this->runGit(
            'branch',
            'distribution/core',
            $distributionCommit,
        );

        $this->runGit('bundle', 'create', $bundle, 'main', 'distribution/core');

        $contents = file_get_contents($bundle);

        if ($contents === false) {
            throw new RuntimeException('Unable to read the distribution fixture bundle.');
        }

        $fixture = [
            'bundle' => $contents,
            'main' => $this->runGit('rev-parse', 'HEAD'),
            'distribution' => $distributionCommit,
        ];

        return $repository;
    }

    /**
     * Creates a new commit in the monorepo package.
     */
    protected function updatePackage(): void
    {
        $this->updateTrackedFile(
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
            $this->updateTrackedFile(
                'README.md',
                'Updated distribution package',
            );
        } finally {
            $this->runGit('switch', 'main');
        }
    }

    /**
     * Commits only the tracked fixture file without staging it separately
     * or resolving a commit identifier that the caller does not use.
     */
    private function updateTrackedFile(string $filename, string $contents): void
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . $filename;

        if (file_put_contents($path, $contents) !== strlen($contents)) {
            throw new RuntimeException('Unable to update the Git test fixture.');
        }

        $this->runGit('commit', '-m', 'Update ' . $filename, '--', $filename);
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
