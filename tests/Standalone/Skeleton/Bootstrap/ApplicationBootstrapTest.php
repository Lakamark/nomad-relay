<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Modules\ModuleOrigin;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the shared application bootstrap entry point
 * distributed with the standalone Skeleton.
 */
final class ApplicationBootstrapTest extends TestCase
{
    /**
     * Verifies that the shared bootstrap constructs a runtime
     * with the default status module registered and enabled.
     */
    public function testCreatesRuntimeWithDefaultStatusModule(): void
    {
        $bootstrapFile = dirname(__DIR__, 4)
            . '/packages/skeleton/bootstrap/app.php';

        $this->assertFileExists($bootstrapFile);

        $runtime = require $bootstrapFile;

        $this->assertInstanceOf(ApplicationRuntime::class, $runtime);

        $modules = $runtime->modules;

        $this->assertNotNull($modules);

        $definition = $modules->find('nomadrelay.status');

        $this->assertNotNull($definition);

        $this->assertSame(
            ModuleOrigin::BuiltIn,
            $definition->origin,
        );

        $this->assertTrue(
            $modules->isEnabled('nomadrelay.status')
        );
    }
}
