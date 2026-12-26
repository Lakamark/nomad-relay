<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Composer;

use PHPUnit\Framework\TestCase;

/**
 * Protects the public Toolkit lock file used for standalone installations.
 */
final class ToolkitPublicLockTest extends TestCase
{
    /**
     * Reject local path distributions in both runtime and development dependencies.
     */
    public function testPublicLockContainsNoLocalPathDistributions(): void
    {
        $json = file_get_contents(dirname(__DIR__, 3) . '/packages/toolkit/composer.lock');
        $this->assertIsString($json);
        $lock = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        $positions = [];
        foreach (['packages', 'packages-dev'] as $section) {
            $this->assertIsArray($lock[$section] ?? null);

            // Report only one-based positions within each section to keep names and URLs private.
            $position = 0;
            foreach ($lock[$section] as $package) {
                ++$position;
                if (($package['dist']['type'] ?? null) === 'path') {
                    $positions[] = $section . '[' . $position . ']';
                }
            }
        }

        $this->assertSame(
            0,
            count($positions),
            'The public Toolkit lock must not contain local path distributions. '
            . 'Affected positions (starting at 1): ' . implode(', ', $positions),
        );
    }
}
