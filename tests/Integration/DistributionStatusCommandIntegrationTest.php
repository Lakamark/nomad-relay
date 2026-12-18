<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use NomadRelay\Monorepo\Distribution\DistributionPackage;
use NomadRelay\Monorepo\Distribution\DistributionStatusCommand;
use NomadRelay\Monorepo\Distribution\GitRepository;
use NomadRelay\Monorepo\Tests\Support\GitRepositoryTestCase;

final class DistributionStatusCommandIntegrationTest extends GitRepositoryTestCase
{
    private string $output = '';
    private string $error = '';

    public function testReportsUpToDateDistribution(): void
    {
        $repository = $this->createDistributionRepository();

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(0, $exitCode);
        $this->assertSame('core: up to date' . PHP_EOL, $this->output);
    }

    public function testReportsAvailableDistributionUpdate(): void
    {
        $repository = $this->createDistributionRepository();

        $this->createFileCommit(
            'packages/core/README.md',
            'Updated Core package',
        );

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(0, $exitCode);
        $this->assertSame('core: update available' . PHP_EOL, $this->output);
    }

    public function testReportsDistributionAhead(): void
    {
        $repository = $this->createDistributionRepository();

        $this->runGit('switch', 'distribution/core');

        $this->createFileCommit(
            'README.md',
            'Updated distribution package',
        );

        $this->runGit('switch', 'main');

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(1, $exitCode);
        $this->assertSame('core: distribution ahead' . PHP_EOL, $this->output);
    }

    public function testReportsDivergedDistribution(): void
    {
        $repository = $this->createDistributionRepository();

        $this->runGit('switch', 'distribution/core');

        $this->createFileCommit(
            'README.md',
            'Independent distribution changes',
        );

        $this->runGit('switch', 'main');

        $this->createFileCommit(
            'packages/core/README.md',
            'Independent monorepo changes',
        );

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(1, $exitCode);
        $this->assertSame('core: diverged histories' . PHP_EOL, $this->output);
    }

    /**
     * Initializes a package repository with a synchronized
     * distribution branch.
     */
    private function createDistributionRepository(): GitRepository
    {
        $repository = $this->initializePackageRepository();

        $extractedCommit = $repository->splitSubtree(
            prefix: 'packages/core',
        );

        $this->runGit(
            'branch',
            'distribution/core',
            $extractedCommit,
        );

        return $repository;
    }

    public function testReportsUnrelatedDistribution(): void
    {
        $repository = $this->initializePackageRepository();

        $tree = $this->runGit('rev-parse', 'HEAD:packages/core');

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

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(1, $exitCode);
        $this->assertSame('core: unrelated histories' . PHP_EOL, $this->output);
    }

    public function testReportsMissingDistributionBranch(): void
    {
        $repository = $this->initializePackageRepository();

        $command = $this->createCommand(
            repository: $repository,
            branch: 'missing-branch',
        );

        $exitCode = $command->run(['core']);

        $this->assertSame(3, $exitCode);
        $this->assertSame('', $this->output);
        $this->assertSame(
            'core: distribution inspection failed' . PHP_EOL,
            $this->error,
        );
    }

    /**
     * Creates a distribution command capturing standard output
     * and standard error for the requested distribution branch.
     */
    private function createCommand(
        GitRepository $repository,
        string $branch = 'distribution/core',
    ): DistributionStatusCommand {
        return DistributionStatusCommand::forRepository(
            repository: $repository,
            packages: [
                'core' => new DistributionPackage(
                    prefix: 'packages/core',
                    remote: $this->directory,
                    branch: $branch,
                ),
            ],
            stdout: function (string $message): void {
                $this->output .= $message;
            },
            stderr: function (string $message): void {
                $this->error .= $message;
            },
        );
    }
}
