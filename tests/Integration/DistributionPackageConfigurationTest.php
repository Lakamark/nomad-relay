<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use NomadRelay\Monorepo\Distribution\DistributionPackage;
use PHPUnit\Framework\TestCase;

final class DistributionPackageConfigurationTest extends TestCase
{
    public function testConfigurationDefinesCorePackage(): void
    {
        $path = $this->configurationPath();

        $this->assertFileExists($path);

        $packages = require $path;

        $this->assertIsArray($packages);
        $this->assertArrayHasKey('core', $packages);

        $package = $packages['core'];

        $this->assertInstanceOf(DistributionPackage::class, $package);
        $this->assertSame('packages/core', $package->prefix);
        $this->assertSame(
            'https://github.com/Lakamark/nomad-relay-core.git',
            $package->remote,
        );
        $this->assertSame('main', $package->branch);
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

    /**
     * Returns the absolute path to the package distribution configuration.
     */
    private function configurationPath(): string
    {
        return dirname(__DIR__, 2)
            . '/scripts/distribution/config/packages.php';
    }
}
