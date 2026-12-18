<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

use InvalidArgumentException;

/**
 * Defines the source directory and remote distribution
 * destination of a monorepo package.
 */
final readonly class DistributionPackage
{
    /**
     * @param string $prefix Repository-relative package directory.
     * @param string $remote Git distribution repository.
     * @param string $branch Target distribution branch.
     *
     * @throws InvalidArgumentException When the package prefix, remote or branch is empty.
     */
    public function __construct(
        public string $prefix,
        public string $remote,
        public string $branch,
    ) {
        $this->assertNotEmpty($prefix, 'prefix');
        $this->assertNotEmpty($remote, 'remote');
        $this->assertNotEmpty($branch, 'branch');
    }

    /**
     * Ensures that a required package property is not empty
     * or composed entirely of whitespace.
     *
     * @throws InvalidArgumentException When the value is empty or blank.
     */
    private function assertNotEmpty(string $value, string $property): void
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException(
                sprintf('The package %s must not be empty.', $property),
            );
        }
    }
}
