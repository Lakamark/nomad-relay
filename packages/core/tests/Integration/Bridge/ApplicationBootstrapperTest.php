<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Bridge;

use NomadRelay\Application\Application;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Bridge\ApplicationBootstrapper;
use NomadRelay\Routing\Router;
use PHPUnit\Framework\TestCase;

/**
 * Verifies application runtime construction through the optional bridge.
 */
final class ApplicationBootstrapperTest extends TestCase
{
    /**
     * Verifies that a minimal application can be constructed without
     * configuration files, registered modules or a custom provider.
     */
    public function testCreatesMinimalApplicationRuntime(): void
    {
        $directory = sys_get_temp_dir()
            . '/nomadrelay-bridge-'
            . bin2hex(random_bytes(8));

        $this->assertTrue(mkdir($directory, 0700));

        try {
            $bootstrapper = new ApplicationBootstrapper();

            $runtime = $bootstrapper->createRuntime(
                projectDirectory: $directory,
                systemEnvironment: [],
            );

            $this->assertInstanceOf(
                ApplicationRuntime::class,
                $runtime
            );

            $this->assertInstanceOf(
                Application::class,
                $runtime->application
            );

            $this->assertInstanceOf(
                Router::class,
                $runtime->router
            );

            $this->assertSame([], $runtime->router->routes());
        } finally {
            rmdir($directory);
        }
    }
}
