<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use InvalidArgumentException;
use NomadRelay\Monorepo\Distribution\GitRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use FilesystemIterator;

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

    public function testResolveTreeReturnsTheTreeOfAnExistingCommit(): void
    {
        $this->initializeRepository();
        file_put_contents(
            $this->directory . DIRECTORY_SEPARATOR . 'README.md',
            "# Example package\n",
        );

        $this->runGit('add', 'README.md');

        $expectedTree = $this->runGit('write-tree');

        $this->createCommit('Initial test commit');

        $repository = new GitRepository($this->directory);

        self::assertSame(
            $expectedTree,
            $repository->resolveTree('HEAD'),
        );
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

    public function testResolveTreeRejectsAnUnknownReference(): void
    {
        $this->initializeRepository();
        $repository = new GitRepository($this->directory);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Git command failed:/');

        $repository->resolveTree('refs/heads/missing-branch');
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

        self::assertFileExists($file);

        $this->expectException(InvalidArgumentException::class);

        new GitRepository($file);
    }

    public function testResolveTreeRejectsADirectoryOutsideAGitRepository(): void
    {
        $directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'nomadrelay-no-git-'
            . bin2hex(random_bytes(16));

        if (!mkdir($directory, 0700)) {
            throw new RuntimeException(
                'Unable to create the temporary directory.',
            );
        }

        $previousCeiling = getenv('GIT_CEILING_DIRECTORIES');

        try {
            putenv('GIT_CEILING_DIRECTORIES=' . dirname($directory));

            $repository = new GitRepository($directory);

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches('/^Git command failed:/');

            $repository->resolveTree('HEAD');
        } finally {
            if ($previousCeiling === false) {
                putenv('GIT_CEILING_DIRECTORIES');
            } else {
                putenv('GIT_CEILING_DIRECTORIES=' . $previousCeiling);
            }

            rmdir($directory);
        }
    }

    public function testResolveCommitReturnsTheCommitIdentifier(): void
    {
        $this->initializeRepository();
        file_put_contents(
            $this->directory . DIRECTORY_SEPARATOR . 'README.md',
            "# Example package\n",
        );

        $this->runGit('add', 'README.md');
        $this->createCommit('Initial test commit');

        $expectedCommit = $this->runGit('rev-parse', 'HEAD');

        $repository = new GitRepository($this->directory);

        $this->assertSame(
            $expectedCommit,
            $repository->resolveCommit('HEAD'),
        );
    }

    public function testResolveCommitRejectsAnUnknownReference(): void
    {
        $this->initializeRepository();
        $repository = new GitRepository($this->directory);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Git command failed:/');

        $repository->resolveCommit('refs/heads/missing-branch');
    }

    public function testResolveCommitRejectsATreeObject(): void
    {
        $this->initializeRepository();

        file_put_contents(
            $this->directory . DIRECTORY_SEPARATOR . 'README.md',
            "# Example package\n",
        );

        $this->runGit('add', 'README.md');

        $tree = $this->runGit('write-tree');

        $repository = new GitRepository($this->directory);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Git command failed:/');

        $repository->resolveCommit($tree);
    }

    public function testIsAncestorReturnsTrueForTheSameCommit(): void
    {
        $this->initializeRepository();

        $commit = $this->createFileCommit('README.md', 'Initial content');

        $repository = new GitRepository($this->directory);

        self::assertTrue(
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

        self::assertFalse(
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

        self::assertFalse(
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

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Git command failed:/');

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

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Git command failed:/');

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

        self::assertTrue(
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

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not be empty.',
        );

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

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not be empty.',
        );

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

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not contain null bytes.',
        );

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

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not contain null bytes.',
        );

        $repository->isAncestor(
            ancestor: 'HEAD',
            descendant: $reference,
        );
    }

    #[DataProvider('optionLikeReferenceProvider')]
    public function testResolveCommitRejectsUnknownOptionLikeReferences(
        string $reference,
    ): void {
        $this->initializeRepository();

        $repository = new GitRepository($this->directory);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Git command failed:/');

        $repository->resolveCommit($reference);
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testResolveCommitRejectsAnEmptyReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not be empty.',
        );

        $repository->resolveCommit($reference);
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testResolveCommitRejectsReferencesContainingNullBytes(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not contain null bytes.',
        );

        $repository->resolveCommit($reference);
    }

    #[DataProvider('emptyReferenceProvider')]
    public function testResolveTreeRejectsAnEmptyReference(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not be empty.',
        );

        $repository->resolveTree($reference);
    }

    #[DataProvider('nullByteReferenceProvider')]
    public function testResolveTreeRejectsReferencesContainingNullBytes(
        string $reference,
    ): void {
        $repository = new GitRepository($this->directory);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The Git reference must not contain null bytes.',
        );

        $repository->resolveTree($reference);
    }

    #[DataProvider('optionLikeReferenceProvider')]
    public function testResolveTreeRejectsUnknownOptionLikeReferences(
        string $reference,
    ): void {
        $this->initializeRepository();

        $repository = new GitRepository($this->directory);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Git command failed:/');

        $repository->resolveTree($reference);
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

    /**
     * Creates a committed file and returns the resulting commit identifier.
     *
     * The repository must already be initialized.
     */
    private function createFileCommit(
        string $filename,
        string $content,
    ): string {
        $path = $this->directory . DIRECTORY_SEPARATOR . $filename;

        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException(
                'Unable to write the Git test fixture.',
            );
        }

        $this->runGit('add', '--', $filename);

        $this->createCommit('Update ' . $filename);

        return $this->runGit('rev-parse', 'HEAD');
    }
}
