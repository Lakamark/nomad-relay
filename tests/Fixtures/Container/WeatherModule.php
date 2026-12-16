<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Container;

use NomadRelay\Contracts\Module\ModuleInterface;

final readonly class WeatherModule implements ModuleInterface
{
    public function __construct(
        public WeatherService $weather,
    ) {
    }

    public function load(): void
    {
    }
}
