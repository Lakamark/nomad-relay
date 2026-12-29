<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Providers;

use App\Providers\ApplicationServiceProvider;
use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Modules\ModuleRegistryView;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the application service provider distributed
 * with the standalone Skeleton.
 */
final class ApplicationServiceProviderTest extends TestCase
{
    /**
     * Verifies that the default provider supports the Core
     * application bridge contract.
     */
    public function testImplementsApplicationProviderContract(): void
    {
        $this->assertTrue(
            is_subclass_of(
                ApplicationServiceProvider::class,
                ApplicationProviderInterface::class,
            ),
            'The Skeleton provider must implement the Core application provider contract.'
        );
    }

    /**
     * Verifies that the default provider accepts a read-only
     * module registry view and registers no additional services.
     */
    public function testRegistersNoServicesByDefault(): void
    {
        $modules = new ModuleRegistryView(
            new ModuleRegistry()
        );

        $provider = new ApplicationServiceProvider();

        $services = $provider->register(
            environment: [],
            modules: $modules,
        );

        $this->assertSame([], $services);
    }
}
