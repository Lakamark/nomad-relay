<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Container;

final readonly class WeatherService
{
    public function __construct(
        public TemperatureConverter $converter,
    ) {
    }
}
