<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration;

use NomadRelay\Contracts\Module\ModuleInterface;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that Core contracts are available through
 * the Toolkit Composer autoloader.
 */
final class CoreDependencyTest extends TestCase
{
    public function testCoreModuleContractIsAvailable(): void
    {
        self::assertTrue(
            interface_exists(ModuleInterface::class),
        );
    }
}
