<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use InvalidArgumentException;
use NomadRelay\Monorepo\Distribution\DistributionComparator;
use NomadRelay\Monorepo\Distribution\GitRepository;
use NomadRelay\Monorepo\Distribution\PackageExtractor;
use NomadRelay\Monorepo\Tests\Support\GitRepositoryTestCase;
use RuntimeException;

/**
 * Verifies package extraction against isolated Git repositories.
 */
final class PackageExtractorTest extends GitRepositoryTestCase
{
    public function testExtractReturnsACommitMatchingTheRequestedPackageRevision(): void
    {
        $extractor = $this->createExtractor();
        $source = $this->runGit('rev-parse', 'HEAD');
        $expectedTree = $this->runGit('rev-parse', $source . ':packages/core');

        // Make an accidental extraction from HEAD observable.
        $this->createFileCommit('packages/core/README.md', 'Updated Core package');

        $commit = $extractor->extract(
            prefix: 'packages/core',
            reference: $source,
        );

        $this->assertSame('commit', $this->runGit('cat-file', '-t', $commit));
        $this->assertSame($expectedTree, $this->runGit('rev-parse', $commit . '^{tree}'));
    }

    public function testExtractDefaultsToHead(): void
    {
        $extractor = $this->createExtractor();
        $expectedTree = $this->runGit('rev-parse', 'HEAD:packages/core');

        $commit = $extractor->extract('packages/core');

        $this->assertSame($expectedTree, $this->runGit('rev-parse', $commit . '^{tree}'));
    }

    public function testExtractIsReproducible(): void
    {
        $extractor = $this->createExtractor();

        $first = $extractor->extract('packages/core');
        $second = $extractor->extract('packages/core');

        $this->assertSame($first, $second);
    }

    public function testExtractRejectsAMissingPackage(): void
    {
        $extractor = $this->createExtractor();

        $this->expectException(RuntimeException::class);

        $extractor->extract('packages/missing');
    }

    public function testExtractRejectsAnUnknownReference(): void
    {
        $extractor = $this->createExtractor();

        $this->expectException(RuntimeException::class);

        $extractor->extract(
            prefix: 'packages/core',
            reference: 'refs/heads/missing-branch',
        );
    }

    public function testExtractRejectsAnInvalidPrefix(): void
    {
        $extractor = $this->createExtractor();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid Git subtree prefix.');

        $extractor->extract('../core');
    }

    public function testExtractRejectsAShallowRepository(): void
    {
        $this->initializePackageRepository();
        $clone = new GitRepository($this->createShallowClone());
        $extractor = $this->createExtractor($clone);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'Cannot split a subtree from a shallow Git repository.',
        );

        $extractor->extract('packages/core');
    }

    /**
     * Initializes a package repository unless the test supplies its own.
     */
    private function createExtractor(?GitRepository $repository = null): PackageExtractor
    {
        return new PackageExtractor(
            repository: $repository ?? $this->initializePackageRepository(),
            comparator: new DistributionComparator(),
        );
    }
}
