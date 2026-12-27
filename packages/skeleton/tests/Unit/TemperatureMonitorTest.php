<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Tests\Fixtures\TemperatureMonitor;
use PHPUnit\Framework\TestCase;

/**
 * Demonstrates how to test an isolated application component.
 *
 * These examples can be adapted or removed when implementing
 * your own application features.
 */
final class TemperatureMonitorTest extends TestCase
{
    /**
     * Verify that a temperature below the threshold is safe.
     */
    public function testDoesNotTriggerAlertBelowThreshold(): void
    {
        // Arrange
        $monitor = new TemperatureMonitor(30.0);

        // Act
        $result = $monitor->isAlertActive(29.9);

        // Assert
        $this->assertFalse($result);
    }

    /**
     * Verify the exact boundary of the alert threshold.
     */
    public function testTriggersAlertAtThreshold(): void
    {
        $monitor = new TemperatureMonitor(30.0);

        $this->assertTrue($monitor->isAlertActive(30.0));
    }

    /**
     * Verify that a temperature above the threshold triggers an alert.
     */
    public function testTriggersAlertAboveThreshold(): void
    {
        $monitor = new TemperatureMonitor(30.0);

        $this->assertTrue($monitor->isAlertActive(35.0));
    }
}
