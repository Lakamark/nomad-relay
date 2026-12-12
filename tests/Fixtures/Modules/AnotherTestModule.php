<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;

/**
 * Provides a distinct module implementation for testing
 * module resolution and loading order.
 */
final class AnotherTestModule implements ModuleInterface
{
    public function load(): void
    {
    }
}
