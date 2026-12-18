<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

/**
 * Defines the process exit codes shared by distribution commands.
 */
final class DistributionExitCode
{
    /**
     * The operation completed successfully.
     */
    public const int SUCCESS = 0;

    /**
     * The distribution requires manual review.
     */
    public const int FAILURE = 1;

    /**
     * The command arguments are invalid.
     */
    public const int INVALID_USAGE = 2;

    /**
     * The requested operation could not be completed.
     */
    public const int EXECUTION_ERROR = 3;

    private function __construct()
    {
    }

    /**
     * Maps a distribution synchronization status to a process exit code.
     */
    public static function fromStatus(DistributionStatus $status): int
    {
        return match ($status) {
            DistributionStatus::UpToDate,
            DistributionStatus::UpdateAvailable => self::SUCCESS,

            DistributionStatus::DistributionAhead,
            DistributionStatus::Diverged,
            DistributionStatus::Unrelated => self::FAILURE,
        };
    }
}
