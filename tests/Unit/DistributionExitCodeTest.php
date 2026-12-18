<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit;

use NomadRelay\Monorepo\Distribution\DistributionExitCode;
use NomadRelay\Monorepo\Distribution\DistributionStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DistributionExitCodeTest extends TestCase
{
    public function testDefinesExpectedExitCodes(): void
    {
        $this->assertSame(0, DistributionExitCode::SUCCESS);
        $this->assertSame(1, DistributionExitCode::FAILURE);
        $this->assertSame(2, DistributionExitCode::INVALID_USAGE);
        $this->assertSame(3, DistributionExitCode::EXECUTION_ERROR);
    }

    #[DataProvider('distributionStatusProvider')]
    public function testMapsDistributionStatusToExitCode(
        DistributionStatus $status,
        int $expectedExitCode,
    ): void {
        $this->assertSame(
            $expectedExitCode,
            DistributionExitCode::fromStatus($status),
        );
    }

    /**
     * @return iterable<string, array{DistributionStatus, int}>
     */
    public static function distributionStatusProvider(): iterable
    {
        yield 'up to date' => [DistributionStatus::UpToDate, 0];
        yield 'update available' => [DistributionStatus::UpdateAvailable, 0];
        yield 'distribution ahead' => [DistributionStatus::DistributionAhead, 1];
        yield 'diverged histories' => [DistributionStatus::Diverged, 1];
        yield 'unrelated histories' => [DistributionStatus::Unrelated, 1];
    }
}
