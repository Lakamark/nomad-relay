<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use App\Bootstrap;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use PHPUnit\Framework\TestCase;

/**
 * Verifies environment configuration loading during
 * standalone Skeleton application initialization.
 */
final class BootstrapEnvironmentTest extends TestCase
{
    /**
     * Ensure invalid application settings from a local
     * environment file prevent application initialization.
     */
    public function testRejectsInvalidLocalEnvironmentDuringBootstrap(): void
    {
        $directory = sys_get_temp_dir()
            . '/nomadrelay-bootstrap-'
            . bin2hex(random_bytes(8));

        $configurationDirectory = $directory . '/config';
        $configurationFile = $configurationDirectory . '/environment.php';
        $localEnvironment = $directory . '/.env.local';

        $skeletonConfiguration = dirname(__DIR__, 4)
            . '/packages/skeleton/config/environment.php';

        $this->assertFileExists($skeletonConfiguration);
        $this->assertTrue(mkdir($directory, 0700));

        try {
            $this->assertTrue(mkdir($configurationDirectory, 0700));

            $this->assertTrue(
                copy($skeletonConfiguration, $configurationFile)
            );

            $this->assertNotFalse(
                file_put_contents(
                    $localEnvironment,
                    'APP_TIMEZONE=Invalid/Zone'
                )
            );

            $this->expectException(InvalidConfigurationException::class);

            $this->expectExceptionMessageIs(
                InvalidConfigurationException::invalidTimezone()->getMessage()
            );

            new Bootstrap(
                modules: [],
                projectDirectory: $directory,
                systemEnvironment: [],
            );
        } finally {
            if (is_file($localEnvironment)) {
                unlink($localEnvironment);
            }

            if (is_file($configurationFile)) {
                unlink($configurationFile);
            }

            if (is_dir($configurationDirectory)) {
                rmdir($configurationDirectory);
            }

            rmdir($directory);
        }
    }
}
