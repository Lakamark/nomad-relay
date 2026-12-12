<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;

/**
 * Provides a minimal module implementation for testing
 * the module management system.
 */
final class TestModule implements ModuleInterface
{
    public function load(): void
    {
    }
}
