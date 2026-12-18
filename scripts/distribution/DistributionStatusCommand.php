<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

use Closure;
use RuntimeException;

/**
 * Reports the synchronization status of a package distribution.
 */
final readonly class DistributionStatusCommand
{
    private const int SUCCESS = 0;
    private const int FAILURE = 1;
    private const int INVALID_USAGE = 2;
    private const int EXECUTION_ERROR = 3;

    /**
     * @param array<string, DistributionPackage> $packages Available package definitions.
     * @param Closure(DistributionPackage): DistributionStatus $inspect Package inspector.
     * @param (Closure(string): void)|null $stdout Standard output writer.
     * @param (Closure(string): void)|null $stderr Standard error writer.
     */
    public function __construct(
        private array $packages,
        private Closure $inspect,
        private ?Closure $stdout = null,
        private ?Closure $stderr = null,
    ) {
    }

    /**
     * Creates a distribution status command backed by a Git repository.
     *
     * Package extraction and remote inspection are performed only
     * when a valid package is requested.
     *
     * @param array<string, DistributionPackage> $packages Available package definitions.
     * @param (Closure(string): void)|null $stdout Standard output writer.
     * @param (Closure(string): void)|null $stderr Standard error writer.
     */
    public static function forRepository(
        GitRepository $repository,
        array $packages,
        ?Closure $stdout = null,
        ?Closure $stderr = null,
    ): self {
        $comparator = new DistributionComparator();

        $extractor = new PackageExtractor(
            repository: $repository,
            comparator: $comparator,
        );

        $inspector = new DistributionInspector(
            repository: $repository,
            comparator: $comparator,
        );

        return new self(
            packages: $packages,
            inspect: static function (
                DistributionPackage $package,
            ) use ($extractor, $inspector): DistributionStatus {
                $extractedCommit = $extractor->extract(
                    prefix: $package->prefix,
                );

                return $inspector->inspectRemote(
                    extractedCommit: $extractedCommit,
                    remote: $package->remote,
                    branch: $package->branch,
                );
            },
            stdout: $stdout,
            stderr: $stderr,
        );
    }

    /**
     * Executes the distribution status command.
     *
     * @param list<string> $arguments Command arguments excluding the script name.
     *
     * @return int Process exit code.
     */
    public function run(array $arguments): int
    {
        if (count($arguments) !== 1 || !isset($this->packages[$arguments[0]])) {
            $this->stderr?->__invoke(
                'Usage: composer distribution:status <package>' . PHP_EOL,
            );

            return self::INVALID_USAGE;
        }

        try {
            $status = ($this->inspect)($this->packages[$arguments[0]]);
        } catch (RuntimeException) {
            $this->stderr?->__invoke(
                $arguments[0] . ': distribution inspection failed' . PHP_EOL,
            );

            return self::EXECUTION_ERROR;
        }

        $this->stdout?->__invoke(
            $arguments[0] . ': ' . $this->statusMessage($status) . PHP_EOL,
        );

        return match ($status) {
            DistributionStatus::UpToDate,
            DistributionStatus::UpdateAvailable => self::SUCCESS,

            DistributionStatus::DistributionAhead,
            DistributionStatus::Diverged,
            DistributionStatus::Unrelated => self::FAILURE,
        };
    }

    /**
     * Returns the human-readable message for a distribution status.
     */
    private function statusMessage(DistributionStatus $status): string
    {
        return match ($status) {
            DistributionStatus::UpToDate => 'up to date',
            DistributionStatus::UpdateAvailable => 'update available',
            DistributionStatus::DistributionAhead => 'distribution ahead',
            DistributionStatus::Diverged => 'diverged histories',
            DistributionStatus::Unrelated => 'unrelated histories',
        };
    }
}
