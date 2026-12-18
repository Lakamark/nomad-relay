<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use NomadRelay\Monorepo\Distribution\DistributionPackage;
use NomadRelay\Monorepo\Distribution\DistributionPrepareCommand;
use NomadRelay\Monorepo\Distribution\GitRepository;
use NomadRelay\Monorepo\Tests\Support\DistributionTestCase;

final class DistributionPrepareCommandIntegrationTest extends DistributionTestCase
{
    private string $output = '';
    private string $error = '';

    public function testCreatesPreparationBranchWhenUpdateIsAvailable(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updatePackage();

        $expectedCommit = $repository->splitSubtree(
            prefix: 'packages/core',
        );

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(0, $exitCode);

        $this->assertSame(
            'core: preparation branch created: prepare/core' . PHP_EOL,
            $this->output,
        );

        $this->assertSame('', $this->error);

        $this->assertSame(
            $expectedCommit,
            $this->runGit('rev-parse', 'refs/heads/prepare/core'),
        );
    }

    public function testReportsUpToDateDistribution(): void
    {
        $repository = $this->createDistributionRepository();
        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(0, $exitCode);
        $this->assertSame('core: up to date' . PHP_EOL, $this->output);
        $this->assertSame('', $this->error);

        $this->assertPreparationBranchDoesNotExist();
    }

    public function testReportsDistributionAhead(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updateDistribution();

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(1, $exitCode);

        $this->assertSame(
            'core: distribution ahead' . PHP_EOL,
            $this->output,
        );

        $this->assertSame('', $this->error);

        $this->assertPreparationBranchDoesNotExist();
    }

    public function testReportsDivergedDistribution(): void
    {
        $repository = $this->createDistributionRepository();

        $this->updateDistribution();
        $this->updatePackage();

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(1, $exitCode);

        $this->assertSame(
            'core: diverged histories' . PHP_EOL,
            $this->output,
        );

        $this->assertSame('', $this->error);

        $this->assertPreparationBranchDoesNotExist();
    }

    public function testReportsUnrelatedDistribution(): void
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

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(1, $exitCode);

        $this->assertSame(
            'core: unrelated histories' . PHP_EOL,
            $this->output,
        );

        $this->assertSame('', $this->error);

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

        $command = $this->createCommand($repository);

        $exitCode = $command->run(['core']);

        $this->assertSame(3, $exitCode);
        $this->assertSame('', $this->output);

        $this->assertSame(
            'core: distribution preparation failed' . PHP_EOL,
            $this->error,
        );

        $this->assertSame(
            $originalCommit,
            $this->runGit('rev-parse', 'refs/heads/prepare/core'),
        );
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
            'core: distribution preparation failed' . PHP_EOL,
            $this->error,
        );

        $this->assertPreparationBranchDoesNotExist();
    }

    /**
     * Creates a preparation command capturing both output streams.
     */
    private function createCommand(
        GitRepository $repository,
        string $branch = 'distribution/core',
    ): DistributionPrepareCommand {
        return DistributionPrepareCommand::forRepository(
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
