<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Testing\Climate;

use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Modules\AbstractHttpModule;

/**
 * Provides a community module using automatic controller discovery.
 */
#[DiscoverControllers]
final class ClimateModule extends AbstractHttpModule
{
}
