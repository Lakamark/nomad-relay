<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit;

use InvalidArgumentException;
use NomadRelay\Monorepo\Distribution\DistributionPackage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DistributionPackageTest extends TestCase
{
    public function testStoresPackageConfiguration(): void
    {
        $package = new DistributionPackage(
            prefix: 'packages/core',
            remote: 'https://github.com/Lakamark/nomad-relay-core.git',
            branch: 'main',
        );

        $this->assertSame('packages/core', $package->prefix);
        $this->assertSame(
            'https://github.com/Lakamark/nomad-relay-core.git',
            $package->remote,
        );
        $this->assertSame('main', $package->branch);
    }

    public function testRejectsEmptyPrefix(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The package prefix must not be empty.',
        );

        new DistributionPackage(
            prefix: '',
            remote: 'https://github.com/Lakamark/nomad-relay-core.git',
            branch: 'main',
        );
    }

    public function testRejectsEmptyRemote(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The package remote must not be empty.',
        );

        new DistributionPackage(
            prefix: 'packages/core',
            remote: '',
            branch: 'main',
        );
    }

    public function testRejectsEmptyBranch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'The package branch must not be empty.',
        );

        new DistributionPackage(
            prefix: 'packages/core',
            remote: 'https://github.com/Lakamark/nomad-relay-core.git',
            branch: '',
        );
    }

    public function testAllPackagesHaveValidIdentifiersAndDefinitions(): void
    {
        $path = $this->configurationPath();

        $packages = require $path;

        $this->assertIsArray($packages);
        $this->assertNotEmpty($packages);

        foreach ($packages as $identifier => $package) {
            $this->assertIsString($identifier);

            $this->assertMatchesRegularExpression(
                '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D',
                $identifier,
            );

            $this->assertInstanceOf(DistributionPackage::class, $package);
        }
    }

    #[DataProvider('whitespacePropertyProvider')]
    public function testRejectsWhitespaceOnlyProperties(
        string $prefix,
        string $remote,
        string $branch,
        string $expectedMessage,
    ): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs($expectedMessage);

        new DistributionPackage(
            prefix: $prefix,
            remote: $remote,
            branch: $branch,
        );
    }

    #[DataProvider('invalidPropertyProvider')]
    public function testRejectsInvalidProperties(
        string $prefix,
        string $remote,
        string $branch,
        string $expectedMessage,
    ): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs($expectedMessage);

        new DistributionPackage(
            prefix: $prefix,
            remote: $remote,
            branch: $branch,
        );
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function whitespacePropertyProvider(): iterable
    {
        $remote = 'https://github.com/Lakamark/nomad-relay-core.git';

        yield 'whitespace prefix' => [
            '   ',
            $remote,
            'main',
            'The package prefix must not be empty.',
        ];

        yield 'whitespace remote' => [
            'packages/core',
            "\t",
            'main',
            'The package remote must not be empty.',
        ];

        yield 'whitespace branch' => [
            'packages/core',
            $remote,
            "\n",
            'The package branch must not be empty.',
        ];
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function invalidPropertyProvider(): iterable
    {
        $prefix = 'packages/core';
        $remote = 'https://github.com/Lakamark/nomad-relay-core.git';
        $branch = 'main';

        yield 'empty prefix' => [
            '',
            $remote,
            $branch,
            'The package prefix must not be empty.',
        ];

        yield 'empty remote' => [
            $prefix,
            '',
            $branch,
            'The package remote must not be empty.',
        ];

        yield 'empty branch' => [
            $prefix,
            $remote,
            '',
            'The package branch must not be empty.',
        ];

        yield 'whitespace prefix' => [
            '   ',
            $remote,
            $branch,
            'The package prefix must not be empty.',
        ];

        yield 'whitespace remote' => [
            $prefix,
            "\t",
            $branch,
            'The package remote must not be empty.',
        ];

        yield 'whitespace branch' => [
            $prefix,
            $remote,
            "\n",
            'The package branch must not be empty.',
        ];
    }

    /**
     * Returns the absolute path to the package distribution configuration.
     */
    private function configurationPath(): string
    {
        return dirname(__DIR__, 2)
            . '/scripts/distribution/config/packages.php';
    }
}
