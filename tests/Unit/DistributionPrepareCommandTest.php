<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit;

use Closure;
use NomadRelay\Monorepo\Distribution\DistributionPackage;
use NomadRelay\Monorepo\Distribution\DistributionPrepareCommand;
use NomadRelay\Monorepo\Distribution\DistributionStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DistributionPrepareCommandTest extends TestCase
{
    private string $output = '';
    private string $error = '';

    public function testPassesRequestedPackageToPreparer(): void
    {
        $packages = $this->createPackages();

        $command = new DistributionPrepareCommand(
            packages: $packages,
            prepare: static function (
                DistributionPackage $package,
                string $branch,
            ) use ($packages): DistributionStatus {
                self::assertSame($packages['example'], $package);

                return DistributionStatus::UpdateAvailable;
            },
        );

        $exitCode = $command->run(['example']);

        $this->assertSame(0, $exitCode);
    }

    public function testDisplaysPreparationBranchForRequestedPackage(): void
    {
        $command = $this->createCommand(
            static fn (
                DistributionPackage $package,
                string $branch,
            ): DistributionStatus => DistributionStatus::UpdateAvailable,
        );

        $exitCode = $command->run(['example']);

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            'example: preparation branch created: prepare/example' . PHP_EOL,
            $this->output,
        );
        $this->assertSame('', $this->error);
    }

    public function testPreparationFailureIdentifiesRequestedPackage(): void
    {
        $command = $this->createCommand(
            static function (
                DistributionPackage $package,
                string $branch,
            ): never {
                throw new RuntimeException('Git command failed.');
            },
        );

        $exitCode = $command->run(['example']);

        $this->assertSame(3, $exitCode);
        $this->assertSame('', $this->output);
        $this->assertSame(
            'example: distribution preparation failed' . PHP_EOL,
            $this->error,
        );
    }

    #[DataProvider('preparationBranchProvider')]
    public function testGeneratesPreparationBranchFromPackageIdentifier(
        string $identifier,
        string $expectedBranch,
    ): void {
        $command = new DistributionPrepareCommand(
            packages: $this->createPackages(),
            prepare: static function (
                DistributionPackage $package,
                string $branch,
            ) use ($expectedBranch): DistributionStatus {
                self::assertSame($expectedBranch, $branch);

                return DistributionStatus::UpdateAvailable;
            },
        );

        $exitCode = $command->run([$identifier]);

        $this->assertSame(0, $exitCode);
    }

    public function testCallsPreparerExactlyOnce(): void
    {
        $calls = 0;

        $command = new DistributionPrepareCommand(
            packages: $this->createPackages(),
            prepare: static function (
                DistributionPackage $package,
                string $branch,
            ) use (&$calls): DistributionStatus {
                $calls++;

                return DistributionStatus::UpdateAvailable;
            },
        );

        $command->run(['core']);

        $this->assertSame(1, $calls);
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidArgumentsProvider')]
    public function testRejectsInvalidArguments(array $arguments): void
    {
        $command = new DistributionPrepareCommand(
            packages: $this->createPackages(),
            prepare: static function (
                DistributionPackage $package,
                string $branch,
            ): never {
                self::fail('Package preparation should not be called.');
            },
        );

        $exitCode = $command->run($arguments);

        $this->assertSame(2, $exitCode);
    }

    #[DataProvider('distributionStatusProvider')]
    public function testReturnsExpectedExitCode(
        DistributionStatus $status,
        int $expectedExitCode,
    ): void {
        $command = new DistributionPrepareCommand(
            packages: $this->createPackages(),
            prepare: static fn (
                DistributionPackage $package,
                string $branch,
            ): DistributionStatus => $status,
        );

        $exitCode = $command->run(['core']);

        $this->assertSame($expectedExitCode, $exitCode);
    }

    public function testPreparationFailureReturnsExecutionErrorExitCode(): void
    {
        $command = new DistributionPrepareCommand(
            packages: $this->createPackages(),
            prepare: static function (
                DistributionPackage $package,
                string $branch,
            ): never {
                throw new RuntimeException('Git command failed.');
            },
        );

        $exitCode = $command->run(['core']);

        $this->assertSame(3, $exitCode);
    }

    #[DataProvider('distributionOutputProvider')]
    public function testWritesDistributionStatusToStandardOutput(
        DistributionStatus $status,
        string $expectedMessage,
    ): void {
        $command = $this->createCommand(
            static fn (
                DistributionPackage $package,
                string $branch,
            ): DistributionStatus => $status,
        );

        $command->run(['core']);

        $this->assertSame($expectedMessage . PHP_EOL, $this->output);
        $this->assertSame('', $this->error);
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidArgumentsProvider')]
    public function testInvalidArgumentsWriteUsageToStandardError(
        array $arguments,
    ): void {
        $command = $this->createCommand(
            static function (
                DistributionPackage $package,
                string $branch,
            ): never {
                self::fail('Package preparation should not be called.');
            },
        );

        $command->run($arguments);

        $this->assertSame('', $this->output);
        $this->assertSame(
            'Usage: composer distribution:prepare <package>' . PHP_EOL,
            $this->error,
        );
    }

    public function testPreparationFailureWritesToStandardError(): void
    {
        $command = $this->createCommand(
            static function (
                DistributionPackage $package,
                string $branch,
            ): never {
                throw new RuntimeException('Git command failed.');
            },
        );

        $command->run(['core']);

        $this->assertSame('', $this->output);
        $this->assertSame(
            'core: distribution preparation failed' . PHP_EOL,
            $this->error,
        );
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function invalidArgumentsProvider(): iterable
    {
        yield 'missing package' => [[]];
        yield 'unknown package' => [['unknown-package']];
        yield 'extra arguments' => [['core', 'unexpected']];
    }

    /**
     * @return iterable<string, array{DistributionStatus, int}>
     */
    public static function distributionStatusProvider(): iterable
    {
        yield 'up to date' => [
            DistributionStatus::UpToDate,
            0,
        ];

        yield 'update available' => [
            DistributionStatus::UpdateAvailable,
            0,
        ];

        yield 'distribution ahead' => [
            DistributionStatus::DistributionAhead,
            1,
        ];

        yield 'diverged histories' => [
            DistributionStatus::Diverged,
            1,
        ];

        yield 'unrelated histories' => [
            DistributionStatus::Unrelated,
            1,
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function preparationBranchProvider(): iterable
    {
        yield 'core package' => ['core', 'prepare/core'];
        yield 'example package' => ['example', 'prepare/example'];
    }

    /**
     * @return iterable<string, array{DistributionStatus, string}>
     */
    public static function distributionOutputProvider(): iterable
    {
        yield 'up to date' => [
            DistributionStatus::UpToDate,
            'core: up to date',
        ];

        yield 'update available' => [
            DistributionStatus::UpdateAvailable,
            'core: preparation branch created: prepare/core',
        ];

        yield 'distribution ahead' => [
            DistributionStatus::DistributionAhead,
            'core: distribution ahead',
        ];

        yield 'diverged histories' => [
            DistributionStatus::Diverged,
            'core: diverged histories',
        ];

        yield 'unrelated histories' => [
            DistributionStatus::Unrelated,
            'core: unrelated histories',
        ];
    }

    /**
     * Creates a preparation command capturing both output streams.
     *
     * @param Closure(DistributionPackage, string): DistributionStatus $prepare
     */
    private function createCommand(Closure $prepare): DistributionPrepareCommand
    {
        return new DistributionPrepareCommand(
            packages: $this->createPackages(),
            prepare: $prepare,
            stdout: function (string $message): void {
                $this->output .= $message;
            },
            stderr: function (string $message): void {
                $this->error .= $message;
            },
        );
    }

    /**
     * Creates isolated package definitions for command tests.
     *
     * @return array<string, DistributionPackage>
     */
    private function createPackages(): array
    {
        return [
            'core' => new DistributionPackage(
                prefix: 'packages/core',
                remote: 'https://example.com/core.git',
                branch: 'main',
            ),
            'example' => new DistributionPackage(
                prefix: 'packages/example',
                remote: 'https://example.com/example.git',
                branch: 'develop',
            ),
        ];
    }
}
