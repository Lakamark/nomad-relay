<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;

/**
 * Provides a non-instantiable module implementation
 * for module definition validation tests.
 */
abstract class AbstractTestModule implements ModuleInterface
{
}
