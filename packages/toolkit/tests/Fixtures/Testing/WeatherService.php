<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Testing;

/**
 * Provides configurable weather data for dependency injection tests.
 */
final readonly class WeatherService
{
    /**
     * Creates a weather service with a predefined location.
     */
    public function __construct(
        private string $location,
    ) {
    }

    /**
     * Returns the configured location.
     */
    public function location(): string
    {
        return $this->location;
    }
}
