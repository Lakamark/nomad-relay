<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

use Closure;
use RuntimeException;

/**
 * Coordinates local preparation of a configured package distribution.
 */
final readonly class DistributionPrepareCommand
{
    private const int SUCCESS = 0;
    private const int FAILURE = 1;
    private const int INVALID_USAGE = 2;
    private const int EXECUTION_ERROR = 3;

    private const string BRANCH_PREFIX = 'prepare/';

    /**
     * @param array<string, DistributionPackage> $packages Available package definitions.
     * @param Closure(DistributionPackage, string): DistributionStatus $prepare Package preparer.
     * @param (Closure(string): void)|null $stdout Standard output writer.
     * @param (Closure(string): void)|null $stderr Standard error writer.
     */
    public function __construct(
        private array $packages,
        private Closure $prepare,
        private ?Closure $stdout = null,
        private ?Closure $stderr = null,
    ) {
    }

    /**
     * Creates a distribution preparation command backed by a Git repository.
     *
     * Package extraction, remote inspection and local branch creation
     * are performed only when a valid package is requested.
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

        $preparer = new DistributionPreparer(
            repository: $repository,
            extractor: $extractor,
            inspector: $inspector,
        );

        return new self(
            packages: $packages,
            prepare: $preparer->prepare(...),
            stdout: $stdout,
            stderr: $stderr,
        );
    }

    /**
     * Executes the distribution preparation command.
     *
     * @param list<string> $arguments Command arguments excluding the script name.
     *
     * @return int Process exit code.
     */
    public function run(array $arguments): int
    {
        if (count($arguments) !== 1 || !isset($this->packages[$arguments[0]])) {
            $this->stderr?->__invoke(
                'Usage: composer distribution:prepare <package>' . PHP_EOL,
            );

            return self::INVALID_USAGE;
        }

        $identifier = $arguments[0];
        $package = $this->packages[$identifier];
        $branch = self::BRANCH_PREFIX . $identifier;

        try {
            $status = ($this->prepare)($package, $branch);
        } catch (RuntimeException) {
            $this->stderr?->__invoke(
                $identifier . ': distribution preparation failed' . PHP_EOL,
            );

            return self::EXECUTION_ERROR;
        }

        $this->stdout?->__invoke(
            $identifier . ': ' . $this->statusMessage($status, $branch) . PHP_EOL,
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
     * Returns the human-readable preparation result.
     */
    private function statusMessage(
        DistributionStatus $status,
        string $branch,
    ): string {
        return match ($status) {
            DistributionStatus::UpToDate => 'up to date',
            DistributionStatus::UpdateAvailable =>
                'preparation branch created: ' . $branch,
            DistributionStatus::DistributionAhead => 'distribution ahead',
            DistributionStatus::Diverged => 'diverged histories',
            DistributionStatus::Unrelated => 'unrelated histories',
        };
    }
}
