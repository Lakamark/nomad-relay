<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use InvalidArgumentException;
use NomadRelay\Monorepo\Distribution\GitRepository;
use NomadRelay\Monorepo\Tests\Support\GitRepositoryTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class GitRepositoryTest extends GitRepositoryTestCase
{
    public function testRejectsANonExistingDirectory(): void
    {
        $directory = $this->directory
            . DIRECTORY_SEPARATOR
            . 'missing-directory';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git repository directory does not exist.',
        );

        new GitRepository($directory);
    }

    public function testRejectsAFileInsteadOfADirectory(): void
    {
        $file = $this->directory . DIRECTORY_SEPARATOR . 'example.txt';

        file_put_contents($file, 'Example content');

        $this->assertFileExists($file);

        $this->expectException(InvalidArgumentException::class);

        new GitRepository($file);
    }

    public function testResolveTreeReturnsTheTreeOfAnExistingCommit(): void
    {
        $this->initializeRepository();
        $this->stageFile('README.md', 'Example package');

        $expectedTree = $this->runGit('write-tree');

        $this->createCommit('Initial test commit');

        $repository = new GitRepository($this->directory);

        $this->assertSame(
            $expectedTree,
            $repository->resolveTree('HEAD'),
        );
    }

    public function testResolveTreeRejectsAnUnknownReference(): void
    {
        $this->initializeRepository();

        $repository = new GitRepository($this->directory);

        $this->expectGitFailure();

        $repository->resolveTree('refs/heads/missing-branch');
    }

    public function testResolveTreeRejectsADirectoryOutsideAGitRepository(): void
    {
        $this->withoutParentRepository(function (): void {
            $repository = new GitRepository($this->directory);

            $this->expectGitFailure();

            $repository->resolveTree('HEAD');
        });
    }

    public function testResolveSubtreeReturnsThePackageTree(): void
    {
        $this->initializePackageRepository();

        $repository = new GitRepository($this->directory);

        $commit = $repository->resolveCommit('HEAD');

        $expectedTree = $this->runGit(
            'rev-parse',
            $commit . ':packages/core',
        );

        $this->assertSame(
            $expectedTree,
            $repository->resolveSubtree(
                reference: $commit,
                prefix: 'packages/core',
            ),
        );
    }

    public function testResolveSubtreePreservesHistoricalContents(): void
    {
        $repository = $this->initializePackageRepository();

        $commit = $repository->resolveCommit('HEAD');

        $expectedTree = $this->runGit(
            'rev-parse',
            $commit . ':packages/core',
        );

        $this->createFileCommit(
            'packages/core/README.md',
            'Updated Core package',
        );

        $this->assertSame(
            $expectedTree,
            $repository->resolveSubtree(
                reference: $commit,
                prefix: 'packages/core',
            ),
        );

        $this->assertNotSame(
            $expectedTree,
            $repository->resolveSubtree(
                reference: 'HEAD',
                prefix: 'packages/core',
            ),
        );
    }

    public function testResolveSubtreeRejectsAMissingPackage(): void
    {
        $repository = $this->initializePackageRepository();

        $this->expectGitFailure();

        $repository->resolveSubtree(
            reference: 'HEAD',
            prefix: 'packages/missing',
        );
    }

    public function testResolveSubtreeRejectsAFile(): void
    {
        $repository = $this->initializePackageRepository();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'The Git subtree prefix must reference a directory.',
        );

        $repository->resolveSubtree(
            reference: 'HEAD',
            prefix: 'packages/core/README.md',
        );
    }

    public function testResolveSubtreeRejectsAnUnknownReference(): void
    {
        $repository = $this->initializePackageRepository();

        $this->expectGitFailure();

        $repository->resolveSubtree(
            reference: 'refs/heads/missing-branch',
            prefix: 'packages/core',
        );
    }

    public function testSplitSubtreeSupportsHistoricalRevisions(): void
    {
        $repository = $this->initializePackageRepository();

        $reference = $repository->resolveCommit('HEAD');

        $expectedTree = $repository->resolveSubtree(
            reference: $reference,
            prefix: 'packages/core',
        );

        $this->createFileCommit(
            'packages/core/README.md',
            'Updated Core package',
        );

        $commit = $repository->splitSubtree(
            prefix: 'packages/core',
            reference: $reference,
        );

        $this->assertSame(
            $expectedTree,
            $repository->resolveTree($commit),
        );

        $this->assertNotSame(
            $repository->resolveSubtree('HEAD', 'packages/core'),
            $repository->resolveTree($commit),
        );
    }

    public function testSplitSubtreeDefaultsToHead(): void
    {
        $repository = $this->initializePackageRepository();

        $default = $repository->splitSubtree('packages/core');

        $explicit = $repository->splitSubtree(
            prefix: 'packages/core',
            reference: 'HEAD',
        );

        $this->assertSame($default, $explicit);
    }

    public function testSplitSubtreeRejectsAnUnknownReference(): void
    {
        $repository = $this->initializePackageRepository();

        $this->expectGitFailure();

        $repository->splitSubtree(
            prefix: 'packages/core',
            reference: 'refs/heads/missing-branch',
        );
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testResolveSubtreeRejectsAnEmptyReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectEmptyReference();

        $repository->resolveSubtree(
            reference: $reference,
            prefix: 'packages/core',
        );
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testResolveSubtreeRejectsNullByteReferences(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectNullByteReference();

        $repository->resolveSubtree(
            reference: $reference,
            prefix: 'packages/core',
        );
    }

    #[DataProvider('invalidSubtreePrefixProvider')]
    public function testResolveSubtreeRejectsInvalidPrefixes(
        string $prefix,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Invalid Git subtree prefix.',
        );

        $repository->resolveSubtree(
            reference: 'HEAD',
            prefix: $prefix,
        );
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testResolveTreeRejectsAnEmptyReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectEmptyReference();

        $repository->resolveTree($reference);
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testResolveTreeRejectsReferencesContainingNullBytes(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectNullByteReference();

        $repository->resolveTree($reference);
    }

    #[DataProvider('optionLikeReferenceProvider')]
    public function testResolveTreeRejectsUnknownOptionLikeReferences(
        string $reference,
    ): void {
        $this->initializeRepository();

        $repository = new GitRepository($this->directory);

        $this->expectGitFailure();

        $repository->resolveTree($reference);
    }

    public function testResolveCommitReturnsTheCommitIdentifier(): void
    {
        $this->initializeRepository();
        $commit = $this->createFileCommit('README.md', 'Initial content');
        $repository = new GitRepository($this->directory);

        $this->assertSame($commit, $repository->resolveCommit('HEAD'));
    }

    public function testResolveCommitRejectsAnUnknownReference(): void
    {
        $this->initializeRepository();

        $repository = new GitRepository($this->directory);

        $this->expectGitFailure();

        $repository->resolveCommit('refs/heads/missing-branch');
    }

    public function testResolveCommitRejectsATreeObject(): void
    {
        $this->initializeRepository();

        $this->stageFile('README.md', 'Example package');

        $tree = $this->runGit('write-tree');

        $repository = new GitRepository($this->directory);

        $this->expectGitFailure();

        $repository->resolveCommit($tree);
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testResolveCommitRejectsAnEmptyReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectEmptyReference();

        $repository->resolveCommit($reference);
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testResolveCommitRejectsReferencesContainingNullBytes(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectNullByteReference();

        $repository->resolveCommit($reference);
    }

    #[DataProvider('optionLikeReferenceProvider')]
    public function testResolveCommitRejectsUnknownOptionLikeReferences(
        string $reference,
    ): void {
        $this->initializeRepository();

        $repository = new GitRepository($this->directory);

        $this->expectGitFailure();

        $repository->resolveCommit($reference);
    }

    public function testIsAncestorReturnsTrueForTheSameCommit(): void
    {
        $this->initializeRepository();

        $commit = $this->createFileCommit('README.md', 'Initial content');

        $repository = new GitRepository($this->directory);

        $this->assertTrue(
            $repository->isAncestor(
                ancestor: $commit,
                descendant: $commit,
            ),
        );
    }

    public function testIsAncestorReturnsFalseForAReverseRelationship(): void
    {
        $this->initializeRepository();

        $first = $this->createFileCommit('README.md', 'Initial content');
        $second = $this->createFileCommit('README.md', 'Updated content');

        $repository = new GitRepository($this->directory);

        $this->assertFalse(
            $repository->isAncestor(
                ancestor: $second,
                descendant: $first,
            ),
        );
    }

    public function testIsAncestorReturnsFalseForDivergentBranches(): void
    {
        $this->initializeRepository();

        $this->createFileCommit('README.md', 'Initial content');

        $this->runGit('switch', '-c', 'feature');

        $feature = $this->createFileCommit(
            'feature.txt',
            'Feature content',
        );

        $this->runGit('switch', 'main');

        $main = $this->createFileCommit(
            'main.txt',
            'Main content',
        );

        $repository = new GitRepository($this->directory);

        $this->assertFalse(
            $repository->isAncestor(
                ancestor: $feature,
                descendant: $main,
            ),
        );
    }

    public function testIsAncestorRejectsAnUnknownAncestor(): void
    {
        $this->initializeRepository();

        $commit = $this->createFileCommit('README.md', 'Initial content');

        $repository = new GitRepository($this->directory);

        $this->expectGitFailure();

        $repository->isAncestor(
            ancestor: 'refs/heads/missing-branch',
            descendant: $commit,
        );
    }

    public function testIsAncestorRejectsAnUnknownDescendant(): void
    {
        $this->initializeRepository();

        $commit = $this->createFileCommit('README.md', 'Initial content');

        $repository = new GitRepository($this->directory);

        $this->expectGitFailure();

        $repository->isAncestor(
            ancestor: $commit,
            descendant: 'refs/heads/missing-branch',
        );
    }

    public function testIsAncestorReturnsTrueForAnEarlierCommit(): void
    {
        $this->initializeRepository();

        $ancestor = $this->createFileCommit(
            'README.md',
            'Initial content',
        );

        $descendant = $this->createFileCommit(
            'README.md',
            'Updated content',
        );

        $repository = new GitRepository($this->directory);

        $this->assertTrue(
            $repository->isAncestor(
                ancestor: $ancestor,
                descendant: $descendant,
            ),
        );
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testIsAncestorRejectsAnEmptyAncestor(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectEmptyReference();

        $repository->isAncestor(
            ancestor: $reference,
            descendant: 'HEAD',
        );
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testIsAncestorRejectsAnEmptyDescendant(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectEmptyReference();

        $repository->isAncestor(
            ancestor: 'HEAD',
            descendant: $reference,
        );
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testIsAncestorRejectsAnAncestorContainingNullBytes(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectNullByteReference();

        $repository->isAncestor(
            ancestor: $reference,
            descendant: 'HEAD',
        );
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testIsAncestorRejectsADescendantContainingNullBytes(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectNullByteReference();

        $repository->isAncestor(
            ancestor: 'HEAD',
            descendant: $reference,
        );
    }

    public function testIsShallowRepositoryReturnsFalseForACompleteRepository(): void
    {
        $this->initializeRepository();

        $this->createFileCommit('README.md', 'Initial content');
        $this->createFileCommit('README.md', 'Updated content');

        $repository = new GitRepository($this->directory);

        $this->assertFalse($repository->isShallowRepository());
    }

    public function testIsShallowRepositoryReturnsTrueForAShallowClone(): void
    {
        $this->initializeRepository();

        $this->createFileCommit('README.md', 'Initial content');
        $this->createFileCommit('README.md', 'Updated content');

        $clone = $this->createShallowClone();

        $this->assertSame(
            '1',
            $this->runGit('-C', $clone, 'rev-list', '--count', 'HEAD'),
        );

        $repository = new GitRepository($clone);

        $this->assertTrue($repository->isShallowRepository());
    }

    public function testIsShallowRepositoryRejectsADirectoryOutsideAGitRepository(): void
    {
        $this->withoutParentRepository(function (): void {
            $repository = new GitRepository($this->directory);

            $this->expectGitFailure();

            $repository->isShallowRepository();
        });
    }

    public function testSplitSubtreePreservesThePackageTree(): void
    {
        $repository = $this->initializePackageRepository();
        $expectedTree = $this->runGit('rev-parse', 'HEAD:packages/core');

        $commit = $repository->splitSubtree('packages/core');

        $this->assertMatchesRegularExpression('/^(?:[0-9a-f]{40}|[0-9a-f]{64})$/', $commit);
        $this->assertSame($expectedTree, $this->runGit('rev-parse', $commit . '^{tree}'));
    }

    public function testSplitSubtreeExcludesFilesOutsideThePackage(): void
    {
        $repository = $this->initializePackageRepository();
        $this->createFileCommit('LICENSE', 'Monorepo license');

        $commit = $repository->splitSubtree('packages/core');

        $this->assertSame(
            'README.md',
            $this->runGit('ls-tree', '-r', '--name-only', $commit),
        );

        $this->assertSame(
            'Example Core package',
            $this->runGit('show', $commit . ':README.md'),
        );
    }

    public function testSplitSubtreeIsReproducible(): void
    {
        $repository = $this->initializePackageRepository();

        $first = $repository->splitSubtree('packages/core');
        $second = $repository->splitSubtree('packages/core');

        $this->assertSame($first, $second);
    }

    public function testSplitSubtreeIgnoresUnrelatedChanges(): void
    {
        $repository = $this->initializePackageRepository();

        $before = $repository->splitSubtree('packages/core');

        $this->createFileCommit(
            'README.md',
            'Updated monorepo documentation',
        );

        $after = $repository->splitSubtree('packages/core');

        $this->assertSame($before, $after);
    }

    public function testSplitSubtreeIncludesPackageChanges(): void
    {
        $repository = $this->initializePackageRepository();

        $before = $repository->splitSubtree('packages/core');

        $this->createFileCommit(
            'packages/core/README.md',
            'Updated Core package',
        );

        $after = $repository->splitSubtree('packages/core');

        $this->assertNotSame($before, $after);

        $this->assertSame(
            'Updated Core package',
            $this->runGit('show', $after . ':README.md'),
        );
    }

    public function testSplitSubtreePreservesPreviousPackageHistory(): void
    {
        $repository = $this->initializePackageRepository();

        $before = $repository->splitSubtree('packages/core');

        $this->createFileCommit(
            'packages/core/CHANGELOG.md',
            'First package update',
        );

        $after = $repository->splitSubtree('packages/core');

        $this->assertTrue(
            $repository->isAncestor($before, $after),
        );
    }

    public function testSplitSubtreePreservesTheCurrentBranch(): void
    {
        $repository = $this->initializePackageRepository();

        $branch = $this->runGit('branch', '--show-current');
        $head = $this->runGit('rev-parse', 'HEAD');
        $branches = $this->runGit(
            'for-each-ref',
            '--format=%(refname) %(objectname)',
            'refs/heads',
        );

        $repository->splitSubtree('packages/core');

        $this->assertSame(
            $branch,
            $this->runGit('branch', '--show-current'),
        );

        $this->assertSame(
            $head,
            $this->runGit('rev-parse', 'HEAD'),
        );

        $this->assertSame(
            $branches,
            $this->runGit(
                'for-each-ref',
                '--format=%(refname) %(objectname)',
                'refs/heads',
            ),
        );
    }

    public function testSplitSubtreePreservesTheWorkingDirectory(): void
    {
        $repository = $this->initializePackageRepository();

        $before = $this->runGit('status', '--porcelain');

        $repository->splitSubtree('packages/core');

        $this->assertSame(
            $before,
            $this->runGit('status', '--porcelain'),
        );
    }

    public function testSplitSubtreeRejectsAMissingPackage(): void
    {
        $repository = $this->initializePackageRepository();

        $this->expectException(RuntimeException::class);

        $repository->splitSubtree('packages/missing');
    }

    public function testSplitSubtreeRejectsAShallowRepository(): void
    {
        $this->initializePackageRepository();

        $clone = $this->createShallowClone();

        $repository = new GitRepository($clone);

        $this->assertTrue($repository->isShallowRepository());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'Cannot split a subtree from a shallow Git repository.',
        );

        $repository->splitSubtree('packages/core');
    }

    public function testHasCommonAncestorReturnsTrueForRelatedCommits(): void
    {
        $repository = $this->initializePackageRepository();
        $first = $this->runGit('rev-parse', 'HEAD');

        $this->createFileCommit(
            'packages/core/README.md',
            'Updated Core package',
        );

        $second = $this->runGit('rev-parse', 'HEAD');

        $this->assertTrue(
            $repository->hasCommonAncestor($first, $second),
        );
    }

    public function testHasCommonAncestorReturnsFalseForUnrelatedCommits(): void
    {
        $repository = $this->initializePackageRepository();
        $first = $this->runGit('rev-parse', 'HEAD');

        $tree = $this->runGit('rev-parse', 'HEAD^{tree}');

        $second = $this->runGit(
            'commit-tree',
            $tree,
            '-m',
            'Create an independent root commit',
        );

        $this->assertNotSame($first, $second);

        $this->assertFalse(
            $repository->hasCommonAncestor($first, $second),
        );
    }

    public function testHasCommonAncestorReturnsTrueForTheSameCommit(): void
    {
        $repository = $this->initializePackageRepository();
        $commit = $this->runGit('rev-parse', 'HEAD');

        $this->assertTrue(
            $repository->hasCommonAncestor($commit, $commit),
        );
    }

    public function testHasCommonAncestorReturnsTrueForDivergentBranches(): void
    {
        $repository = $this->initializePackageRepository();
        $initial = $this->runGit('rev-parse', 'HEAD');

        $first = $this->createFileCommit(
            'packages/core/README.md',
            'First branch content',
        );

        $this->runGit('switch', '-c', 'distribution', $initial);

        $second = $this->createFileCommit(
            'packages/core/README.md',
            'Second branch content',
        );

        $this->assertTrue(
            $repository->hasCommonAncestor($first, $second),
        );
    }

    public function testHasCommonAncestorRejectsAnUnknownFirstReference(): void
    {
        $repository = $this->initializePackageRepository();

        $this->expectGitFailure();

        $repository->hasCommonAncestor(
            first: 'refs/heads/missing-branch',
            second: 'HEAD',
        );
    }

    public function testHasCommonAncestorRejectsAnUnknownSecondReference(): void
    {
        $repository = $this->initializePackageRepository();

        $this->expectGitFailure();

        $repository->hasCommonAncestor(
            first: 'HEAD',
            second: 'refs/heads/missing-branch',
        );
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testHasCommonAncestorRejectsAnEmptyFirstReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('The Git reference must not be empty.');

        $repository->hasCommonAncestor($reference, 'HEAD');
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testHasCommonAncestorRejectsAnEmptySecondReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('The Git reference must not be empty.');

        $repository->hasCommonAncestor('HEAD', $reference);
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testHasCommonAncestorRejectsNullBytesInFirstReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('The Git reference must not contain null bytes.');

        $repository->hasCommonAncestor($reference, 'HEAD');
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testHasCommonAncestorRejectsNullBytesInSecondReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('The Git reference must not contain null bytes.');

        $repository->hasCommonAncestor('HEAD', $reference);
    }

    public function testFetchBranchPreservesTheOriginalFailureWhenCleanupFails(): void
    {
        $this->initializePackageRepository();
        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        // A file in the reference path prevents Git from locking the temporary ref.
        $blocker = $destination . '/.git/refs/nomadrelay';
        $this->assertSame(0, file_put_contents($blocker, ''));

        try {
            $repository->fetchBranch($this->directory, 'missing-branch');
            $this->fail('Expected both fetch and cleanup to fail.');
        } catch (RuntimeException $exception) {
            $original = $exception->getPrevious();
            $this->assertInstanceOf(RuntimeException::class, $original);
            $this->assertStringContainsString('missing-branch', $original->getMessage());
            $this->assertStringStartsWith($original->getMessage(), $exception->getMessage());
            $this->assertStringContainsString('Cleanup also failed:', $exception->getMessage());
            $this->assertSame($original->getCode(), $exception->getCode());
        }
    }

    public function testFetchBranchUsesTheLastConfiguredTransportPolicy(): void
    {
        $this->initializePackageRepository();
        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->runGit('-C', $destination, 'config', '--add', 'protocol.file.allow', 'always');
        $this->runGit('-C', $destination, 'config', '--add', 'protocol.file.allow', 'never');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches("/transport 'file' not allowed/");

        $repository->fetchBranch($this->directory, 'main');
    }

    public function testFetchBranchReturnsTheRemoteCommitIdentifier(): void
    {
        $this->initializePackageRepository();

        $expectedCommit = $this->runGit('rev-parse', 'HEAD');

        $destination = $this->directory
            . DIRECTORY_SEPARATOR
            . 'destination';

        $this->runGit(
            'init',
            '--initial-branch=main',
            $destination,
        );

        $repository = new GitRepository($destination);

        $commit = $repository->fetchBranch(
            remote: $this->directory,
            branch: 'main',
        );

        $this->assertSame($expectedCommit, $commit);
        $this->assertSame(
            $expectedCommit,
            $repository->resolveCommit($commit),
        );
    }

    public function testFetchBranchSupportsNestedBranchNames(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->runGit('switch', '-c', 'release/core');

        $expected = $this->createFileCommit(
            'README.md',
            'Release content',
        );

        $commit = $repository->fetchBranch(
            remote: $this->directory,
            branch: 'release/core',
        );

        $this->assertSame($expected, $commit);
    }

    public function testFetchBranchPreservesTheCurrentBranch(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $originalCommit = $repository->resolveCommit('HEAD');

        $this->createFileCommit('README.md', 'Remote changes');

        $repository->fetchBranch($this->directory, 'main');

        $this->assertSame(
            'main',
            $this->runGit('-C', $destination, 'branch', '--show-current'),
        );

        $this->assertSame(
            $originalCommit,
            $repository->resolveCommit('HEAD'),
        );
    }

    public function testFetchBranchPreservesLocalChanges(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $file = $destination . DIRECTORY_SEPARATOR . 'README.md';

        file_put_contents($file, 'Local modifications');

        $this->createFileCommit('README.md', 'Remote modifications');

        $repository->fetchBranch($this->directory, 'main');

        $this->assertSame(
            'Local modifications',
            file_get_contents($file),
        );
    }

    public function testFetchBranchDoesNotImportRemoteTags(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->createFileCommit('README.md', 'Tagged release');
        $this->runGit('tag', 'v1.0.0');

        $repository->fetchBranch($this->directory, 'main');

        $this->assertSame(
            '',
            $this->runGit('-C', $destination, 'tag', '--list'),
        );
    }

    public function testFetchBranchPreservesExistingLocalTags(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->runGit('-C', $destination, 'tag', 'v1.0.0');

        $original = $repository->resolveCommit('v1.0.0');

        $this->createFileCommit('README.md', 'New release');
        $this->runGit('tag', 'v1.0.0');

        $repository->fetchBranch($this->directory, 'main');

        $this->assertSame(
            $original,
            $repository->resolveCommit('v1.0.0'),
        );
    }

    public function testFetchBranchDoesNotConfigureAPermanentRemote(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $repository->fetchBranch($this->directory, 'main');

        $this->assertSame(
            '',
            $this->runGit('-C', $destination, 'remote'),
        );
    }

    public function testFetchBranchSupportsSuccessiveUpdates(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $first = $repository->fetchBranch($this->directory, 'main');

        $expected = $this->createFileCommit(
            'README.md',
            'Second revision',
        );

        $second = $repository->fetchBranch($this->directory, 'main');

        $this->assertNotSame($first, $second);
        $this->assertSame($expected, $second);
    }

    public function testFetchBranchRejectsAMissingRemoteBranch(): void
    {
        $this->initializePackageRepository();

        $repository = new GitRepository(
            $this->createFetchDestination(),
        );

        $this->expectGitFailure();

        $repository->fetchBranch(
            remote: $this->directory,
            branch: 'missing-branch',
        );
    }

    public function testFetchBranchRejectsAMissingRemoteRepository(): void
    {
        $repository = $this->initializePackageRepository();

        $remote = $this->directory
            . DIRECTORY_SEPARATOR
            . 'missing-repository';

        $this->expectGitFailure();

        $repository->fetchBranch($remote, 'main');
    }

    public function testFetchBranchDoesNotReturnAStaleCommitAfterFailure(): void
    {
        $this->initializePackageRepository();

        $repository = new GitRepository(
            $this->createFetchDestination(),
        );

        $repository->fetchBranch($this->directory, 'main');

        $this->expectGitFailure();

        $repository->fetchBranch(
            $this->directory,
            'missing-branch',
        );
    }

    public function testFetchBranchRejectsUnsupportedRewrittenTransports(): void
    {
        $repository = $this->initializePackageRepository();

        $this->runGit(
            'config',
            '--local',
            'url.nomadrelaytest://fixture/.insteadOf',
            'https://example.invalid/',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches(
            "/transport 'nomadrelaytest' not allowed/",
        );

        $repository->fetchBranch(
            remote: 'https://example.invalid/repository.git',
            branch: 'main',
        );
    }

    public function testFetchBranchRespectsExistingProtocolRestrictions(): void
    {
        $this->initializePackageRepository();

        $repository = new GitRepository(
            $this->createFetchDestination(),
        );

        $previous = getenv('GIT_ALLOW_PROTOCOL');

        try {
            putenv('GIT_ALLOW_PROTOCOL=https');

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches(
                "/transport 'file' not allowed/",
            );

            $repository->fetchBranch($this->directory, 'main');
        } finally {
            $this->restoreEnvironmentVariable(
                'GIT_ALLOW_PROTOCOL',
                $previous,
            );
        }
    }

    public function testFetchBranchPreservesTheParentEnvironment(): void
    {
        $this->initializePackageRepository();

        $repository = new GitRepository(
            $this->createFetchDestination(),
        );

        $previousProtocols = getenv('GIT_ALLOW_PROTOCOL');
        $previousLocale = getenv('LC_ALL');

        try {
            putenv('GIT_ALLOW_PROTOCOL=file');

            $repository->fetchBranch($this->directory, 'main');

            $this->assertSame('file', getenv('GIT_ALLOW_PROTOCOL'));
            $this->assertSame($previousLocale, getenv('LC_ALL'));
        } finally {
            $this->restoreEnvironmentVariable(
                'GIT_ALLOW_PROTOCOL',
                $previousProtocols,
            );

            $this->restoreEnvironmentVariable(
                'LC_ALL',
                $previousLocale,
            );
        }
    }

    public function testFetchBranchPreservesTheParentEnvironmentAfterFailure(): void
    {
        $this->initializePackageRepository();

        $repository = new GitRepository(
            $this->createFetchDestination(),
        );

        $previousProtocols = getenv('GIT_ALLOW_PROTOCOL');
        $previousLocale = getenv('LC_ALL');

        try {
            putenv('GIT_ALLOW_PROTOCOL=file');

            try {
                $repository->fetchBranch(
                    $this->directory,
                    'missing-branch',
                );

                $this->fail('Expected the Git fetch operation to fail.');
            } catch (RuntimeException $exception) {
                $this->assertStringStartsWith(
                    'Git command failed:',
                    $exception->getMessage(),
                );
            }

            $this->assertSame('file', getenv('GIT_ALLOW_PROTOCOL'));
            $this->assertSame($previousLocale, getenv('LC_ALL'));
        } finally {
            $this->restoreEnvironmentVariable(
                'GIT_ALLOW_PROTOCOL',
                $previousProtocols,
            );

            $this->restoreEnvironmentVariable(
                'LC_ALL',
                $previousLocale,
            );
        }
    }

    public function testFetchBranchRespectsRepositoryProtocolRestrictions(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->runGit(
            '-C',
            $destination,
            'config',
            '--local',
            'protocol.file.allow',
            'never',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches(
            "/transport 'file' not allowed/",
        );

        $repository->fetchBranch(
            remote: $this->directory,
            branch: 'main',
        );
    }

    public function testFetchBranchRespectsDefaultProtocolRestrictions(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->runGit(
            '-C',
            $destination,
            'config',
            '--local',
            'protocol.allow',
            'never',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches(
            "/transport 'file' not allowed/",
        );

        $repository->fetchBranch($this->directory, 'main');
    }

    public function testFetchBranchRespectsExplicitProtocolPermission(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->runGit(
            '-C',
            $destination,
            'config',
            '--local',
            'protocol.allow',
            'never',
        );

        $this->runGit(
            '-C',
            $destination,
            'config',
            '--local',
            'protocol.file.allow',
            'always',
        );

        $expected = $this->runGit('rev-parse', 'HEAD');

        $commit = $repository->fetchBranch(
            $this->directory,
            'main',
        );

        $this->assertSame($expected, $commit);
    }

    public function testFetchBranchRespectsRestrictedUserProtocols(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->runGit(
            '-C',
            $destination,
            'config',
            '--local',
            'protocol.file.allow',
            'user',
        );

        $previous = getenv('GIT_PROTOCOL_FROM_USER');

        try {
            putenv('GIT_PROTOCOL_FROM_USER=0');

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches(
                "/transport 'file' not allowed/",
            );

            $repository->fetchBranch($this->directory, 'main');
        } finally {
            $this->restoreEnvironmentVariable(
                'GIT_PROTOCOL_FROM_USER',
                $previous,
            );
        }
    }

    public function testFetchBranchRejectsUnknownProtocolPolicies(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->runGit(
            '-C',
            $destination,
            'config',
            '--local',
            'protocol.file.allow',
            'unknown',
        );

        $this->expectException(RuntimeException::class);

        $repository->fetchBranch($this->directory, 'main');
    }

    public function testFetchBranchPreservesExistingFetchHead(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $this->runGit(
            '-C',
            $destination,
            'fetch',
            '--no-tags',
            $this->directory,
            'refs/heads/main',
        );

        $originalFetchHead = $repository->resolveCommit('FETCH_HEAD');

        $expectedCommit = $this->createFileCommit(
            'README.md',
            'New remote revision',
        );

        $commit = $repository->fetchBranch(
            remote: $this->directory,
            branch: 'main',
        );

        $this->assertSame($expectedCommit, $commit);

        $this->assertNotSame($originalFetchHead, $commit);

        $this->assertSame(
            $originalFetchHead,
            $repository->resolveCommit('FETCH_HEAD'),
        );
    }

    public function testFetchBranchRemovesTemporaryReferencesAfterSuccess(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $repository->fetchBranch($this->directory, 'main');

        $this->assertSame(
            '',
            $this->runGit(
                '-C',
                $destination,
                'for-each-ref',
                '--format=%(refname)',
                'refs/nomadrelay/fetch/',
            ),
        );
    }

    public function testFetchBranchLeavesNoTemporaryReferencesAfterFailure(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        try {
            $repository->fetchBranch(
                $this->directory,
                'missing-branch',
            );

            $this->fail('Expected the Git fetch operation to fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringStartsWith(
                'Git command failed:',
                $exception->getMessage(),
            );
        }

        $this->assertSame(
            '',
            $this->runGit(
                '-C',
                $destination,
                'for-each-ref',
                '--format=%(refname)',
                'refs/nomadrelay/fetch/',
            ),
        );
    }

    public function testFetchBranchPreservesUnrelatedTemporaryReferences(): void
    {
        $this->initializePackageRepository();

        $destination = $this->createFetchDestination();
        $repository = new GitRepository($destination);

        $existingReference = 'refs/nomadrelay/fetch/existing-operation';
        $originalCommit = $repository->resolveCommit('HEAD');

        $this->runGit(
            '-C',
            $destination,
            'update-ref',
            $existingReference,
            $originalCommit,
        );

        $this->createFileCommit(
            'README.md',
            'New remote revision',
        );

        $repository->fetchBranch($this->directory, 'main');

        $this->assertSame(
            $originalCommit,
            $repository->resolveCommit($existingReference),
        );
    }

    public function testCreateBranchPointsToSpecifiedCommit(): void
    {
        $repository = $this->initializePackageRepository();

        $commit = $repository->splitSubtree(
            prefix: 'packages/core',
        );

        $repository->createBranch(
            branch: 'distribution/core',
            commit: $commit,
        );

        $this->assertSame(
            $commit,
            $this->runGit('rev-parse', 'refs/heads/distribution/core'),
        );
    }

    public function testCreateBranchPreservesCurrentBranchAndHead(): void
    {
        $repository = $this->initializePackageRepository();

        $originalBranch = $this->runGit('branch', '--show-current');
        $originalHead = $this->runGit('rev-parse', 'HEAD');

        $commit = $repository->splitSubtree(
            prefix: 'packages/core',
        );

        $repository->createBranch(
            branch: 'distribution/core',
            commit: $commit,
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

    public function testCreateBranchPreservesLocalChanges(): void
    {
        $repository = $this->initializePackageRepository();

        $commit = $repository->splitSubtree(
            prefix: 'packages/core',
        );

        $this->stageFile('README.md', 'Staged changes');

        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . 'README.md';

        $this->assertSame(
            strlen('Unstaged changes'),
            file_put_contents($path, 'Unstaged changes'),
        );

        $repository->createBranch(
            branch: 'distribution/core',
            commit: $commit,
        );

        $this->assertSame(
            'Staged changes',
            $this->runGit('show', ':README.md'),
        );

        $this->assertSame(
            'Unstaged changes',
            file_get_contents($path),
        );
    }

    public function testCreateBranchRejectsExistingBranch(): void
    {
        $repository = $this->initializePackageRepository();

        $originalCommit = $this->runGit('rev-parse', 'HEAD');

        $this->runGit(
            'branch',
            'distribution/core',
            $originalCommit,
        );

        $extractedCommit = $repository->splitSubtree(
            prefix: 'packages/core',
        );

        $this->assertNotSame($originalCommit, $extractedCommit);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches('/^Git command failed:/');

            $repository->createBranch(
                branch: 'distribution/core',
                commit: $extractedCommit,
            );
        } finally {
            $this->assertSame(
                $originalCommit,
                $this->runGit('rev-parse', 'refs/heads/distribution/core'),
            );
        }
    }

    public function testCreateBranchRejectsUnknownCommit(): void
    {
        $repository = $this->initializePackageRepository();

        try {
            $this->expectGitFailure();

            $repository->createBranch(
                branch: 'distribution/core',
                commit: 'unknown-commit',
            );
        } finally {
            $this->assertSame(
                '',
                $this->runGit(
                    'for-each-ref',
                    '--format=%(refname)',
                    'refs/heads/distribution/core',
                ),
            );
        }
    }

    public function testCreateBranchDoesNotConfigureUpstream(): void
    {
        $repository = $this->initializePackageRepository();

        $this->runGit(
            'config',
            '--local',
            'branch.autoSetupMerge',
            'always',
        );

        $repository->createBranch(
            branch: 'distribution/core',
            commit: 'main',
        );

        $this->assertSame(
            '',
            $this->runGit(
                'for-each-ref',
                '--format=%(upstream)',
                'refs/heads/distribution/core',
            ),
        );
    }

    #[DataProvider('invalidBranchNameProvider')]
    public function testCreateBranchRejectsInvalidBranchNames(
        string $branch,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid Git branch name.');

        $repository->createBranch(
            branch: $branch,
            commit: 'HEAD',
        );
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testFetchBranchRejectsAnEmptyRemote(
        string $remote,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);

        $repository->fetchBranch($remote, 'main');
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testFetchBranchRejectsAnEmptyBranch(
        string $branch,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);

        $repository->fetchBranch($this->directory, $branch);
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testFetchBranchRejectsNullBytesInRemote(
        string $remote,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);

        $repository->fetchBranch($remote, 'main');
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testFetchBranchRejectsNullBytesInBranch(
        string $branch,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);

        $repository->fetchBranch($this->directory, $branch);
    }


    #[DataProvider('optionLikeReferenceProvider')]
    public function testHasCommonAncestorRejectsAnOptionLikeFirstReference(
        string $reference,
    ): void {
        $repository = $this->initializePackageRepository();

        $this->expectGitFailure();

        $repository->hasCommonAncestor($reference, 'HEAD');
    }

    #[DataProvider('optionLikeReferenceProvider')]
    public function testHasCommonAncestorRejectsAnOptionLikeSecondReference(
        string $reference,
    ): void {
        $repository = $this->initializePackageRepository();

        $this->expectGitFailure();

        $repository->hasCommonAncestor('HEAD', $reference);
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testSplitSubtreeRejectsAnEmptyReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectEmptyReference();

        $repository->splitSubtree(
            prefix: 'packages/core',
            reference: $reference,
        );
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testSplitSubtreeRejectsNullByteReferences(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectNullByteReference();

        $repository->splitSubtree(
            prefix: 'packages/core',
            reference: $reference,
        );
    }

    #[DataProvider('invalidSubtreePrefixProvider')]
    public function testSplitSubtreeRejectsInvalidPrefixes(
        string $prefix,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Invalid Git subtree prefix.',
        );

        $repository->splitSubtree($prefix);
    }

    #[DataProvider('invalidBranchNameProvider')]
    public function testFetchBranchRejectsInvalidBranchNames(
        string $branch,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid Git branch name.');

        $repository->fetchBranch($this->directory, $branch);
    }

    #[DataProvider('optionLikeReferenceProvider')]
    public function testFetchBranchRejectsOptionLikeRemotes(
        string $remote,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid Git remote.');

        $repository->fetchBranch($remote, 'main');
    }

    #[DataProvider('invalidRemoteProvider')]
    public function testFetchBranchRejectsInvalidRemotes(
        string $remote,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid Git remote.');

        $repository->fetchBranch($remote, 'main');
    }

    #[DataProvider('unsupportedRemoteProtocolProvider')]
    public function testFetchBranchRejectsUnsupportedRemoteProtocols(
        string $remote,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Unsupported Git remote protocol.',
        );

        $repository->fetchBranch($remote, 'main');
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testCreateBranchRejectsAnEmptyCommitReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectEmptyReference();

        $repository->createBranch(
            branch: 'distribution/core',
            commit: $reference,
        );
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testCreateBranchRejectsCommitReferencesContainingNullBytes(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectNullByteReference();

        $repository->createBranch(
            branch: 'distribution/core',
            commit: $reference,
        );
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testCreateBranchRejectsAnEmptyBranchName(
        string $branch,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectEmptyReference();

        $repository->createBranch(
            branch: $branch,
            commit: 'HEAD',
        );
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testCreateBranchRejectsBranchNamesContainingNullBytes(
        string $branch,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectNullByteReference();

        $repository->createBranch(
            branch: $branch,
            commit: 'HEAD',
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidRemoteProvider(): iterable
    {
        yield 'leading space' => [' repository'];
        yield 'trailing space' => ['repository '];
        yield 'leading tab' => ["\trepository"];
        yield 'trailing tab' => ["repository\t"];
        yield 'embedded tab' => ["repo\tsitory"];
        yield 'line feed' => ["repo\nsitory"];
        yield 'carriage return' => ["repo\rsitory"];
        yield 'mixed line endings' => ["repo\r\nsitory"];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function optionLikeReferenceProvider(): iterable
    {
        yield 'help option' => ['--help'];
        yield 'version option' => ['--version'];
        yield 'verify option' => ['--verify'];
        yield 'quiet option' => ['--quiet'];
        yield 'short option' => ['-h'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nullByteReferenceProvider(): iterable
    {
        yield 'null byte only' => ["\0"];
        yield 'leading null byte' => ["\0HEAD"];
        yield 'embedded null byte' => ["HE\0AD"];
        yield 'trailing null byte' => ["HEAD\0"];
        yield 'multiple null bytes' => ["HE\0AD\0"];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function emptyReferenceProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'single space' => [' '];
        yield 'multiple spaces' => ['   '];
        yield 'tab' => ["\t"];
        yield 'line feed' => ["\n"];
        yield 'carriage return' => ["\r"];
        yield 'mixed whitespace' => [" \t\r\n "];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidSubtreePrefixProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'whitespace' => ['   '];
        yield 'tab' => ["\t"];
        yield 'current directory' => ['.'];
        yield 'parent directory' => ['..'];
        yield 'parent traversal' => ['../core'];
        yield 'embedded traversal' => ['packages/../core'];
        yield 'trailing traversal' => ['packages/..'];
        yield 'current directory segment' => ['packages/./core'];
        yield 'unix absolute path' => ['/packages/core'];
        yield 'windows absolute path' => ['C:/packages/core'];
        yield 'windows separator' => ['packages\\core'];
        yield 'network path' => ['//server/packages/core'];
        yield 'double separator' => ['packages//core'];
        yield 'trailing separator' => ['packages/core/'];
        yield 'leading whitespace' => [' packages/core'];
        yield 'trailing whitespace' => ['packages/core '];
        yield 'null byte' => ["packages/core\0"];
        yield 'line feed' => ["packages/core\n"];
        yield 'carriage return' => ["packages/core\r"];
        yield 'option-like prefix' => ['--help'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidBranchNameProvider(): iterable
    {
        yield 'single dot' => ['.'];
        yield 'double dot' => ['..'];
        yield 'parent traversal' => ['../main'];
        yield 'embedded double dot' => ['release..core'];
        yield 'leading slash' => ['/main'];
        yield 'trailing slash' => ['main/'];
        yield 'consecutive slashes' => ['release//core'];
        yield 'space' => ['release core'];
        yield 'colon' => ['main:other'];
        yield 'asterisk' => ['release/*'];
        yield 'question mark' => ['release?'];
        yield 'opening bracket' => ['release[1]'];
        yield 'backslash' => ['release\\core'];
        yield 'tilde' => ['main~1'];
        yield 'caret' => ['main^'];
        yield 'reflog syntax' => ['main@{1}'];
        yield 'lock suffix' => ['main.lock'];
        yield 'trailing dot' => ['main.'];
        yield 'hidden component' => ['release/.core'];
        yield 'leading hyphen' => ['--help'];
        yield 'fully qualified reference' => ['refs/heads/main'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsupportedRemoteProtocolProvider(): iterable
    {
        yield 'HTTP' => ['http://example.invalid/repository.git'];
        yield 'Git' => ['git://example.invalid/repository.git'];
        yield 'FTP' => ['ftp://example.invalid/repository.git'];
        yield 'FTPS' => ['ftps://example.invalid/repository.git'];
        yield 'unknown protocol' => ['custom://example.invalid/repository.git'];
        yield 'uppercase HTTP' => ['HTTP://example.invalid/repository.git'];
    }

    private function expectGitFailure(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Git command failed:/');
    }

    private function expectEmptyReference(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not be empty.',
        );
    }

    private function expectNullByteReference(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not contain null bytes.',
        );
    }

    /**
     * Creates an independent local clone without a configured remote.
     */
    private function createFetchDestination(): string
    {
        $destination = $this->directory
            . DIRECTORY_SEPARATOR
            . 'destination';

        $this->runGit(
            'clone',
            '--no-local',
            '--no-tags',
            '--quiet',
            $this->directory,
            $destination,
        );

        $this->runGit(
            '-C',
            $destination,
            'remote',
            'remove',
            'origin',
        );

        return $destination;
    }

    /**
     * Restores an environment variable to its previous value.
     */
    private function restoreEnvironmentVariable(
        string $name,
        string|false $value,
    ): void {
        if ($value === false) {
            putenv($name);

            return;
        }

        putenv($name . '=' . $value);
    }
}
