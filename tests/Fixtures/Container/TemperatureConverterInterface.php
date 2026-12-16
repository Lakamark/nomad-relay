<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Container;

interface TemperatureConverterInterface
{
    public function toFahrenheit(float $celsius): float;
}
