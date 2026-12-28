<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use App\Bootstrap;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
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
    private string $defaultEnvironment;

    /**
     * Community module configuration used to observe
     * application settings during bootstrap.
     */
    private const array PROBE_MODULES = [
        'example.environment' => [
            'class' => EnvironmentProbeModule::class,
            'origin' => ModuleOrigin::Community,
            'enabled' => true,
        ],
    ];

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

        $this->defaultEnvironment = $this->directory . '/.env';
        $this->localEnvironment = $this->directory . '/.env.local';

        $this->assertFileExists(
            dirname(__DIR__, 4) . '/packages/skeleton/config/environment.php'
        );

        $this->assertTrue(mkdir($this->directory, 0700));
        $this->assertTrue(mkdir($this->configurationDirectory, 0700));

        $this->assertTrue(
            copy(
                dirname(__DIR__, 4) . '/packages/skeleton/config/environment.php',
                $this->configurationFile
            )
        );
    }

    /**
     * Remove temporary application files and reset the module
     * fixture to prevent state leaking between tests.
     */
    protected function tearDown(): void
    {
        try {
            if (isset($this->defaultEnvironment) && is_file($this->defaultEnvironment)) {
                unlink($this->defaultEnvironment);
            }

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
     * Ensure the application service provider receives resolved
     * environment values and the active module registry exactly
     * once during application initialization.
     */
    public function testRegistersApplicationServicesDuringBootstrap(): void
    {
        $this->assertNotFalse(
            file_put_contents(
                $this->localEnvironment,
                'APP_NAME=NomadeHome'
            )
        );

        $calls = 0;
        $receivedName = null;
        $moduleEnabled = null;

        $provider = static function (
            array $environment,
            ModuleRegistry $modules,
        ) use (&$calls, &$receivedName, &$moduleEnabled): array {
            $calls++;

            $receivedName = $environment['APP_NAME'] ?? null;
            $moduleEnabled = $modules->isEnabled('example.environment');

            return [];
        };

        new Bootstrap(
            modules: self::PROBE_MODULES,
            projectDirectory: $this->directory,
            systemEnvironment: [],
            serviceProvider: $provider,
        );

        $this->assertSame(1, $calls);
        $this->assertSame('NomadeHome', $receivedName);
        $this->assertTrue($moduleEnabled);
    }
}
