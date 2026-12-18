<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit;

use NomadRelay\Monorepo\Distribution\DistributionStatus;
use NomadRelay\Monorepo\Distribution\DistributionStatusCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DistributionStatusCommandTest extends TestCase
{
    public function testUpdateAvailableReturnsSuccessExitCode(): void
    {
        $command = new DistributionStatusCommand(
            inspect: static fn (string $package): DistributionStatus =>
            DistributionStatus::UpdateAvailable,
        );

        $exitCode = $command->run(['core']);

        $this->assertSame(0, $exitCode);
    }

    public function testInspectionFailureReturnsExecutionErrorExitCode(): void
    {
        $command = new DistributionStatusCommand(
            inspect: static function (string $package): never {
                throw new RuntimeException('Git command failed.');
            },
        );

        $exitCode = $command->run(['core']);

        $this->assertSame(3, $exitCode);
    }

    public function testUpToDatePackageReturnsSuccessExitCode(): void
    {
        $command = new DistributionStatusCommand(
            inspect: static fn (string $package): DistributionStatus =>
            DistributionStatus::UpToDate,
        );

        $exitCode = $command->run(['core']);

        $this->assertSame(0, $exitCode);
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidArgumentsProvider')]
    public function testInvalidArgumentsWriteUsageToStandardError(
        array $arguments,
    ): void {
        $error = '';

        $command = new DistributionStatusCommand(
            inspect: static function (string $package): never {
                self::fail('Package inspection should not be called.');
            },
            stderr: static function (string $message) use (&$error): void {
                $error .= $message;
            },
        );

        $command->run($arguments);

        $this->assertSame(
            'Usage: composer distribution:status <package>' . PHP_EOL,
            $error,
        );
    }

    public function testInspectionFailureWritesToStandardError(): void
    {
        $error = '';

        $command = new DistributionStatusCommand(
            inspect: static function (string $package): never {
                throw new RuntimeException('Git command failed.');
            },
            stderr: static function (string $message) use (&$error): void {
                $error .= $message;
            },
        );

        $command->run(['core']);

        $this->assertSame(
            'core: distribution inspection failed' . PHP_EOL,
            $error,
        );
    }

    public function testInspectionFailureDoesNotWriteToStandardOutput(): void
    {
        $output = '';

        $command = new DistributionStatusCommand(
            inspect: static function (string $package): never {
                throw new RuntimeException('Git command failed.');
            },
            stdout: static function (string $message) use (&$output): void {
                $output .= $message;
            },
        );

        $command->run(['core']);

        $this->assertSame('', $output);
    }

    #[DataProvider('distributionRequiringReviewProvider')]
    public function testDistributionRequiringReviewReturnsFailureExitCode(
        DistributionStatus $status,
    ): void {
        $command = new DistributionStatusCommand(
            inspect: static fn (string $package): DistributionStatus => $status,
        );

        $exitCode = $command->run(['core']);

        $this->assertSame(1, $exitCode);
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidArgumentsProvider')]
    public function testInvalidArgumentsReturnInvalidUsageExitCode(
        array $arguments,
    ): void {
        $command = new DistributionStatusCommand(
            inspect: static function (string $package): never {
                self::fail('Package inspection should not be called.');
            },
        );

        $exitCode = $command->run($arguments);

        $this->assertSame(2, $exitCode);
    }

    #[DataProvider('distributionStatusOutputProvider')]
    public function testDistributionStatusWritesToStandardOutput(
        DistributionStatus $status,
        string $expectedMessage,
    ): void {
        $output = '';

        $command = new DistributionStatusCommand(
            inspect: static fn (string $package): DistributionStatus => $status,
            stdout: static function (string $message) use (&$output): void {
                $output .= $message;
            },
        );

        $command->run(['core']);

        $this->assertSame(
            $expectedMessage . PHP_EOL,
            $output,
        );
    }

    #[DataProvider('distributionStatusProvider')]
    public function testDistributionStatusDoesNotWriteToStandardError(
        DistributionStatus $status,
    ): void {
        $error = '';

        $command = new DistributionStatusCommand(
            inspect: static fn (string $package): DistributionStatus => $status,
            stderr: static function (string $message) use (&$error): void {
                $error .= $message;
            },
        );

        $command->run(['core']);

        $this->assertSame('', $error);
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidArgumentsProvider')]
    public function testInvalidArgumentsDoNotWriteToStandardOutput(
        array $arguments,
    ): void {
        $output = '';

        $command = new DistributionStatusCommand(
            inspect: static function (string $package): never {
                self::fail('Package inspection should not be called.');
            },
            stdout: static function (string $message) use (&$output): void {
                $output .= $message;
            },
        );

        $command->run($arguments);

        $this->assertSame('', $output);
    }

    /**
     * @return iterable<string, array{DistributionStatus}>
     */
    public static function distributionRequiringReviewProvider(): iterable
    {
        yield 'distribution ahead' => [DistributionStatus::DistributionAhead];
        yield 'diverged histories' => [DistributionStatus::Diverged];
        yield 'unrelated histories' => [DistributionStatus::Unrelated];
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
     * @return iterable<string, array{DistributionStatus, string}>
     */
    public static function distributionStatusOutputProvider(): iterable
    {
        yield 'update available' => [
            DistributionStatus::UpdateAvailable,
            'core: update available',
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

        yield 'up to date' => [
            DistributionStatus::UpToDate,
            'core: up to date',
        ];
    }

    /**
     * @return iterable<string, array{DistributionStatus}>
     */
    public static function distributionStatusProvider(): iterable
    {
        foreach (DistributionStatus::cases() as $status) {
            yield $status->name => [$status];
        }
    }
}
