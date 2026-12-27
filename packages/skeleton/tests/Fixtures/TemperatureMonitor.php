<?php

declare(strict_types=1);

namespace App\Tests\Fixtures;

/**
 * Example temperature monitor used to demonstrate unit testing.
 *
 * This class belongs exclusively to the test suite.
 * Replace it with your own application examples as needed.
 */
final readonly class TemperatureMonitor
{
    /**
     * Configure the temperature threshold in degrees Celsius.
     */
    public function __construct(
        private float $threshold,
    ) {
    }

    /**
     * Determine whether the temperature has reached the alert threshold.
     */
    public function isAlertActive(float $temperature): bool
    {
        return $temperature >= $this->threshold;
    }
}
