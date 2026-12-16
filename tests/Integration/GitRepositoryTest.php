<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use FilesystemIterator;
use InvalidArgumentException;
use NomadRelay\Monorepo\Distribution\GitRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class GitRepositoryTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'nomadrelay-git-'
            . bin2hex(random_bytes(16));

        if (!mkdir($directory, 0700)) {
            throw new RuntimeException(
                'Unable to create the temporary Git repository directory.',
            );
        }

        $this->directory = $directory;
    }

    protected function tearDown(): void
    {
        if (isset($this->directory) && is_dir($this->directory)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $this->directory,
                    FilesystemIterator::SKIP_DOTS,
                ),
                RecursiveIteratorIterator::CHILD_FIRST,
            );

            foreach ($iterator as $item) {
                $path = $item->getPathname();

                if ($item->isDir() && !$item->isLink()) {
                    rmdir($path);

                    continue;
                }

                if (PHP_OS_FAMILY === 'Windows' && !$item->isLink()) {
                    chmod($path, 0666);
                }

                unlink($path);
            }

            rmdir($this->directory);
        }

        parent::tearDown();
    }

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
     * Initializes an isolated Git repository for tests that require
     * an existing repository.
     */
    private function initializeRepository(): void
    {
        $this->runGit('init', '--initial-branch=main');
    }

    /**
     * Creates a commit from staged files using a temporary test identity.
     *
     * The configuration applies only to the current Git command.
     */
    private function createCommit(string $message): void
    {
        $this->runGit(
            '-c',
            'user.name=NomadRelay Tests',
            '-c',
            'user.email=tests@example.com',
            '-c',
            'commit.gpgSign=false',
            'commit',
            '-m',
            $message,
        );
    }

    private function stageFile(string $filename, string $content): void
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . $filename;

        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException('Unable to write the Git test fixture.');
        }

        $this->runGit('add', '--', $filename);
    }

    /**
     * Creates a committed file and returns the resulting commit identifier.
     *
     * The repository must already be initialized.
     */
    private function createFileCommit(
        string $filename,
        string $content,
    ): string {
        $this->stageFile($filename, $content);

        $this->createCommit('Update ' . $filename);

        return $this->runGit('rev-parse', 'HEAD');
    }

    /**
     * Prevents Git from discovering repositories above the temporary
     * test directory and restores the original environment afterwards.
     *
     * @param callable(): void $callback
     */
    private function withoutParentRepository(callable $callback): void
    {
        $previousCeiling = getenv('GIT_CEILING_DIRECTORIES');

        try {
            putenv(
                'GIT_CEILING_DIRECTORIES=' . dirname($this->directory),
            );

            $callback();
        } finally {
            if ($previousCeiling === false) {
                putenv('GIT_CEILING_DIRECTORIES');
            } else {
                putenv('GIT_CEILING_DIRECTORIES=' . $previousCeiling);
            }
        }
    }

    /**
     * Creates a temporary monorepo containing a committed Core package.
     */
    private function initializePackageRepository(): GitRepository
    {
        $this->initializeRepository();

        $package = $this->directory
            . DIRECTORY_SEPARATOR . 'packages'
            . DIRECTORY_SEPARATOR . 'core';

        if (!mkdir($package, 0700, true)) {
            throw new RuntimeException(
                'Unable to create the package directory.',
            );
        }

        $this->createFileCommit(
            'packages/core/README.md',
            'Example Core package',
        );

        $this->createFileCommit(
            'README.md',
            'Monorepo documentation',
        );

        return new GitRepository($this->directory);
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

    private function createShallowClone(): string
    {
        $clone = $this->directory . DIRECTORY_SEPARATOR . 'shallow-clone';
        $this->runGit('clone', '--no-local', '--depth=1', '--quiet', $this->directory, $clone);

        return $clone;
    }

    private function runGit(string ...$arguments): string
    {
        $process = proc_open(
            ['git', ...$arguments],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            $this->directory,
        );

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start Git.');
        }

        fclose($pipes[0]);

        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode !== 0 || $output === false) {
            throw new RuntimeException(
                'Git command failed: ' . trim((string) $error),
            );
        }

        return trim($output);
    }
}
