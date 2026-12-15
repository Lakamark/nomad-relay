<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Container;

final readonly class TemperatureConverter implements TemperatureConverterInterface
{
    public function toFahrenheit(float $celsius): float
    {
        return ($celsius * 9 / 5) + 32;
    }
}
