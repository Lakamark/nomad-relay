<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Weather;

use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Modules\AbstractHttpModule;

/**
 * Provides an HTTP module fixture for controller discovery.
 */
#[DiscoverControllers]
final class WeatherModule extends AbstractHttpModule
{
}
