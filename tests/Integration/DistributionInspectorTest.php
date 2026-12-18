<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use InvalidArgumentException;
use NomadRelay\Monorepo\Distribution\DistributionComparator;
use NomadRelay\Monorepo\Distribution\DistributionInspector;
use NomadRelay\Monorepo\Distribution\DistributionStatus;
use NomadRelay\Monorepo\Distribution\GitRepository;
use NomadRelay\Monorepo\Tests\Support\GitRepositoryTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * Verifies distribution status against isolated Git histories.
 */
final class DistributionInspectorTest extends GitRepositoryTestCase
{
    public function testIdenticalCommitsAreUpToDate(): void
    {
        $inspector = $this->createInspector();
        $commit = $this->runGit('rev-parse', 'HEAD');

        $status = $inspector->inspect(
            extractedCommit: $commit,
            distributionCommit: $commit,
        );

        $this->assertSame(DistributionStatus::UpToDate, $status);
    }

    public function testNewerExtractedCommitRequiresAnUpdate(): void
    {
        $inspector = $this->createInspector();
        $distributionCommit = $this->runGit('rev-parse', 'HEAD');

        $this->createFileCommit(
            'packages/core/README.md',
            'Updated Core package',
        );

        $extractedCommit = $this->runGit('rev-parse', 'HEAD');

        $status = $inspector->inspect(
            extractedCommit: $extractedCommit,
            distributionCommit: $distributionCommit,
        );

        $this->assertSame(DistributionStatus::UpdateAvailable, $status);
    }

    public function testDifferentCommitsWithIdenticalTreesAreUpToDate(): void
    {
        $inspector = $this->createInspector();
        $extractedCommit = $this->runGit('rev-parse', 'HEAD');

        $this->runGit(
            'commit',
            '--allow-empty',
            '-m',
            'Simulate a distribution commit without content changes',
        );

        $distributionCommit = $this->runGit('rev-parse', 'HEAD');

        $this->assertNotSame($extractedCommit, $distributionCommit);

        $status = $inspector->inspect(
            extractedCommit: $extractedCommit,
            distributionCommit: $distributionCommit,
        );

        $this->assertSame(DistributionStatus::UpToDate, $status);
    }

    public function testDivergentCommitsRequireReview(): void
    {
        $inspector = $this->createInspector();
        $initialCommit = $this->runGit('rev-parse', 'HEAD');

        $this->createFileCommit(
            'packages/core/README.md',
            'Updated extracted package',
        );

        $extractedCommit = $this->runGit('rev-parse', 'HEAD');

        $this->runGit('switch', '-c', 'distribution', $initialCommit);

        $this->createFileCommit(
            'packages/core/README.md',
            'Independent distribution change',
        );

        $distributionCommit = $this->runGit('rev-parse', 'HEAD');

        $status = $inspector->inspect(
            extractedCommit: $extractedCommit,
            distributionCommit: $distributionCommit,
        );

        $this->assertSame(DistributionStatus::Diverged, $status);
    }

    public function testDistributionAheadOfExtractionRequiresReview(): void
    {
        $inspector = $this->createInspector();
        $extractedCommit = $this->runGit('rev-parse', 'HEAD');

        $this->createFileCommit(
            'packages/core/README.md',
            'Newer distribution content',
        );

        $distributionCommit = $this->runGit('rev-parse', 'HEAD');

        $status = $inspector->inspect(
            extractedCommit: $extractedCommit,
            distributionCommit: $distributionCommit,
        );

        $this->assertSame(DistributionStatus::DistributionAhead, $status);
    }

    public function testUnrelatedHistoriesRequireReview(): void
    {
        $inspector = $this->createInspector();
        $extractedCommit = $this->runGit('rev-parse', 'HEAD');

        $this->createFileCommit(
            'packages/core/README.md',
            'Independent distribution content',
        );

        $tree = $this->runGit('rev-parse', 'HEAD^{tree}');

        $distributionCommit = $this->runGit(
            'commit-tree',
            $tree,
            '-m',
            'Create an unrelated distribution history',
        );

        $status = $inspector->inspect(
            extractedCommit: $extractedCommit,
            distributionCommit: $distributionCommit,
        );

        $this->assertSame(DistributionStatus::Unrelated, $status);
    }

    public function testUnrelatedHistoriesWithIdenticalTreesRequireReview(): void
    {
        $inspector = $this->createInspector();
        $extractedCommit = $this->runGit('rev-parse', 'HEAD');
        $tree = $this->runGit('rev-parse', 'HEAD^{tree}');

        $distributionCommit = $this->runGit(
            'commit-tree',
            $tree,
            '-m',
            'Create an unrelated history with identical contents',
        );

        $this->assertNotSame($extractedCommit, $distributionCommit);

        $status = $inspector->inspect(
            extractedCommit: $extractedCommit,
            distributionCommit: $distributionCommit,
        );

        $this->assertSame(DistributionStatus::Unrelated, $status);
    }

    public function testInspectRejectsAShallowRepository(): void
    {
        $this->initializePackageRepository();

        $repository = new GitRepository($this->createShallowClone());
        $inspector = $this->createInspector($repository);

        $commit = $repository->resolveCommit('HEAD');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'Cannot inspect a distribution from a shallow Git repository.',
        );

        $inspector->inspect(
            extractedCommit: $commit,
            distributionCommit: $commit,
        );
    }

    public function testInspectRejectsAnUnknownExtractedCommit(): void
    {
        $inspector = $this->createInspector();

        $this->expectException(RuntimeException::class);

        $inspector->inspect(
            extractedCommit: 'refs/heads/missing-extraction',
            distributionCommit: 'HEAD',
        );
    }

    public function testInspectRejectsAnUnknownDistributionCommit(): void
    {
        $inspector = $this->createInspector();

        $this->expectException(RuntimeException::class);

        $inspector->inspect(
            extractedCommit: 'HEAD',
            distributionCommit: 'refs/heads/missing-distribution',
        );
    }

    public function testInspectRejectsATreeAsExtractedCommit(): void
    {
        $inspector = $this->createInspector();
        $tree = $this->runGit('rev-parse', 'HEAD^{tree}');

        $this->expectException(RuntimeException::class);

        $inspector->inspect(
            extractedCommit: $tree,
            distributionCommit: 'HEAD',
        );
    }

    public function testInspectRejectsATreeAsDistributionCommit(): void
    {
        $inspector = $this->createInspector();
        $tree = $this->runGit('rev-parse', 'HEAD^{tree}');

        $this->expectException(RuntimeException::class);

        $inspector->inspect(
            extractedCommit: 'HEAD',
            distributionCommit: $tree,
        );
    }

    public function testRemoteDistributionWithIdenticalCommitIsUpToDate(): void
    {
        $inspector = $this->createInspector();
        $extractedCommit = $this->runGit('rev-parse', 'HEAD');

        $remote = $this->createRemoteDistribution();

        $status = $inspector->inspectRemote(
            extractedCommit: $extractedCommit,
            remote: $remote,
            branch: 'main',
        );

        $this->assertSame(DistributionStatus::UpToDate, $status);
    }

    public function testNewerExtractedCommitRequiresRemoteDistributionUpdate(): void
    {
        $inspector = $this->createInspector();

        $remote = $this->createRemoteDistribution();

        $extractedCommit = $this->createFileCommit(
            'packages/core/README.md',
            'Updated Core package',
        );

        $status = $inspector->inspectRemote(
            extractedCommit: $extractedCommit,
            remote: $remote,
            branch: 'main',
        );

        $this->assertSame(DistributionStatus::UpdateAvailable, $status);
    }

    public function testNewerRemoteDistributionIsAhead(): void
    {
        $inspector = $this->createInspector();
        $extractedCommit = $this->runGit('rev-parse', 'HEAD');

        $this->createFileCommit(
            'packages/core/README.md',
            'Updated remote distribution',
        );

        $remote = $this->createRemoteDistribution();

        $status = $inspector->inspectRemote(
            extractedCommit: $extractedCommit,
            remote: $remote,
            branch: 'main',
        );

        $this->assertSame(DistributionStatus::DistributionAhead, $status);
    }

    public function testDivergedRemoteDistributionIsDetected(): void
    {
        $inspector = $this->createInspector();
        $commonAncestor = $this->runGit('rev-parse', 'HEAD');

        $this->createFileCommit(
            'packages/core/README.md',
            'Remote distribution changes',
        );

        $remote = $this->createRemoteDistribution();

        $this->runGit('switch', '--detach', $commonAncestor);

        $extractedCommit = $this->createFileCommit(
            'packages/core/README.md',
            'Extracted package changes',
        );

        $status = $inspector->inspectRemote(
            extractedCommit: $extractedCommit,
            remote: $remote,
            branch: 'main',
        );

        $this->assertSame(DistributionStatus::Diverged, $status);
    }

    public function testUnrelatedRemoteDistributionIsDetected(): void
    {
        $inspector = $this->createInspector();
        $remote = $this->createRemoteDistribution();

        $this->createFileCommit(
            'packages/core/README.md',
            'Unrelated package history',
        );

        $tree = $this->runGit('rev-parse', 'HEAD^{tree}');

        $extractedCommit = $this->runGit(
            'commit-tree',
            $tree,
            '-m',
            'Create an unrelated package history',
        );

        $status = $inspector->inspectRemote(
            extractedCommit: $extractedCommit,
            remote: $remote,
            branch: 'main',
        );

        $this->assertSame(DistributionStatus::Unrelated, $status);
    }

    public function testMissingRemoteBranchThrowsAnException(): void
    {
        $inspector = $this->createInspector();
        $remote = $this->createRemoteDistribution();
        $extractedCommit = $this->runGit('rev-parse', 'HEAD');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Git command failed:/');

        $inspector->inspectRemote(
            extractedCommit: $extractedCommit,
            remote: $remote,
            branch: 'missing-branch',
        );
    }

    public function testRemoteInspectionRejectsShallowRepositoryBeforeFetch(): void
    {
        $this->initializePackageRepository();

        $repository = new GitRepository(
            $this->createShallowClone(),
        );

        $inspector = $this->createInspector($repository);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'Cannot inspect a distribution from a shallow Git repository.',
        );

        $inspector->inspectRemote(
            extractedCommit: 'HEAD',
            remote: $this->directory,
            branch: 'missing-branch',
        );
    }

    #[DataProvider('invalidReferenceProvider')]
    public function testInspectRejectsAnInvalidExtractedReference(
        string $reference,
    ): void {
        $inspector = $this->createInspector();

        $this->expectException(InvalidArgumentException::class);

        $inspector->inspect(
            extractedCommit: $reference,
            distributionCommit: 'HEAD',
        );
    }

    #[DataProvider('invalidReferenceProvider')]
    public function testInspectRejectsAnInvalidDistributionReference(
        string $reference,
    ): void {
        $inspector = $this->createInspector();

        $this->expectException(InvalidArgumentException::class);

        $inspector->inspect(
            extractedCommit: 'HEAD',
            distributionCommit: $reference,
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidReferenceProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'whitespace' => ['   '];
        yield 'tab' => ["\t"];
        yield 'line feed' => ["\n"];
        yield 'null byte' => ["\0"];
        yield 'embedded null byte' => ["HE\0AD"];
    }

    /**
     * Creates a bare distribution repository from the current Git history.
     */
    private function createRemoteDistribution(): string
    {
        $remote = $this->directory
            . DIRECTORY_SEPARATOR
            . 'distribution.git';

        $this->runGit(
            'clone',
            '--bare',
            $this->directory,
            $remote,
        );

        return $remote;
    }

    /**
     * Creates an inspector for an isolated package repository.
     */
    private function createInspector(
        ?GitRepository $repository = null,
    ): DistributionInspector {
        return new DistributionInspector(
            repository: $repository ?? $this->initializePackageRepository(),
            comparator: new DistributionComparator(),
        );
    }
}
