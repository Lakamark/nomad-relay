<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Providers;

use App\Providers\ApplicationServiceProvider;
use NomadRelay\Modules\ModuleRegistry;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the application service provider distributed
 * with the standalone Skeleton.
 */
final class ApplicationServiceProviderTest extends TestCase
{
    /**
     * Ensure the default application service provider does
     * not register additional application-specific services.
     */
    public function testRegistersNoServicesByDefault(): void
    {
        $modules = ModuleRegistry::fromDefinitions([], []);

        $provider = new ApplicationServiceProvider();

        $services = $provider->register(
            environment: [],
            modules: $modules,
        );

        $this->assertSame([], $services);
    }
}
