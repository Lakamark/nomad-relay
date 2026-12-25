<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Climate;

use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Modules\AbstractHttpModule;

/**
 * Provides a module with controller routes that intentionally
 * conflict with the Weather module.
 */
#[DiscoverControllers]
final class ClimateModule extends AbstractHttpModule
{
}
