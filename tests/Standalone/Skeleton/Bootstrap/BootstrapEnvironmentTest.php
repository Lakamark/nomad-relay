<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use App\Bootstrap;
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Monorepo\Tests\Standalone\Skeleton\Fixtures\Modules\EnvironmentProbeModule;
use PHPUnit\Framework\TestCase;

/**
 * Verifies environment configuration loading during
 * standalone Skeleton application initialization.
 */
final class BootstrapEnvironmentTest extends TestCase
{
    private string $directory;
    private string $configurationDirectory;
    private string $configurationFile;
    private string $localEnvironment;

    /**
     * Create an isolated application directory containing the
     * default environment key declarations distributed by
     * the Skeleton.
     */
    protected function setUp(): void
    {
        parent::setUp();

        EnvironmentProbeModule::$loadedConfig = null;

        $this->directory = sys_get_temp_dir()
            . '/nomadrelay-bootstrap-'
            . bin2hex(random_bytes(8));

        $this->configurationDirectory = $this->directory . '/config';
        $this->configurationFile = $this->configurationDirectory . '/environment.php';
        $this->localEnvironment = $this->directory . '/.env.local';

        $skeletonConfiguration = dirname(__DIR__, 4)
            . '/packages/skeleton/config/environment.php';

        $this->assertFileExists($skeletonConfiguration);
        $this->assertTrue(mkdir($this->directory, 0700));
        $this->assertTrue(mkdir($this->configurationDirectory, 0700));

        $this->assertTrue(
            copy($skeletonConfiguration, $this->configurationFile)
        );
    }

    /**
     * Remove temporary application files and reset the module
     * fixture to prevent state leaking between tests.
     */
    protected function tearDown(): void
    {
        try {
            EnvironmentProbeModule::$loadedConfig = null;

            if (isset($this->localEnvironment) && is_file($this->localEnvironment)) {
                unlink($this->localEnvironment);
            }

            if (isset($this->configurationFile) && is_file($this->configurationFile)) {
                unlink($this->configurationFile);
            }

            if (isset($this->configurationDirectory) && is_dir($this->configurationDirectory)) {
                rmdir($this->configurationDirectory);
            }

            if (isset($this->directory) && is_dir($this->directory)) {
                rmdir($this->directory);
            }
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Ensure invalid application settings from a local
     * environment file prevent application initialization.
     */
    public function testRejectsInvalidLocalEnvironmentDuringBootstrap(): void
    {
        $this->assertNotFalse(
            file_put_contents(
                $this->localEnvironment,
                'APP_TIMEZONE=Invalid/Zone'
            )
        );

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            InvalidConfigurationException::invalidTimezone()->getMessage()
        );

        new Bootstrap(
            modules: [],
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure a community module receives the application
     * configuration resolved from the local environment file.
     */
    public function testInjectsResolvedConfigurationIntoCommunityModule(): void
    {
        $this->assertNotFalse(
            file_put_contents(
                $this->localEnvironment,
                'APP_NAME=NomadeHome'
            )
        );

        $bootstrap = new Bootstrap(
            modules: [
                'example.environment' => [
                    'class' => EnvironmentProbeModule::class,
                    'origin' => ModuleOrigin::Community,
                    'enabled' => true,
                ],
            ],
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $bootstrap->runtime->application->boot();

        $config = EnvironmentProbeModule::$loadedConfig;

        $this->assertInstanceOf(ApplicationConfig::class, $config);
        $this->assertSame('NomadeHome', $config->name);
    }
}
