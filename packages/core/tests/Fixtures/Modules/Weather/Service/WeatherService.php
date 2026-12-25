<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Weather\Service;

final readonly class WeatherService
{
    public function __construct(
        public string $location,
    ) {
    }
}
