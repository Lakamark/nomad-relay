<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit;

use NomadRelay\Monorepo\Distribution\DistributionComparator;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DistributionComparatorTest extends TestCase
{
    public function testIdenticalTreesDoNotRequireAnUpdate(): void
    {
        $tree = 'b6c0cf64d90e5d35cc49e779ef5eac381f4ea51b';

        $comparator = new DistributionComparator();

        self::assertFalse(
            $comparator->requiresUpdate(
                extractedTree: $tree,
                distributionTree: $tree,
            ),
        );
    }

    public function testDifferentTreesRequireAnUpdate(): void
    {
        $comparator = new DistributionComparator();

        self::assertTrue(
            $comparator->requiresUpdate(
                extractedTree: 'b7fa02106935098fd56f13456b3c416338afb6f7',
                distributionTree: 'b6c0cf64d90e5d35cc49e779ef5eac381f4ea51b',
            ),
        );
    }

    public function testMatchingTreesPassIntegrityVerification(): void
    {
        $tree = 'b6c0cf64d90e5d35cc49e779ef5eac381f4ea51b';

        $comparator = new DistributionComparator();

        $this->expectNotToPerformAssertions();

        $comparator->assertMatchingTrees(
            sourceTree: $tree,
            extractedTree: $tree,
        );
    }

    public function testDifferentTreesFailIntegrityVerification(): void
    {
        $comparator = new DistributionComparator();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'The extracted Git tree does not match the source package tree.',
        );

        $comparator->assertMatchingTrees(
            sourceTree: 'b6c0cf64d90e5d35cc49e779ef5eac381f4ea51b',
            extractedTree: 'b7fa02106935098fd56f13456b3c416338afb6f7',
        );
    }
}
