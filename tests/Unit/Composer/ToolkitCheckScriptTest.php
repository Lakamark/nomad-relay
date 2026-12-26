<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Composer;

use PHPUnit\Framework\TestCase;

/**
 * Checks how the root Composer script coordinates the Toolkit quality checks.
 */
final class ToolkitCheckScriptTest extends TestCase
{
    /**
     * Validate both manifests before running the package checks, then audit both locks.
     */
    public function testChecksPublicAndLocalToolkitEnvironmentsInOrder(): void
    {
        $json = file_get_contents(dirname(__DIR__, 3) . '/composer.json');
        $this->assertIsString($json);
        $manifest = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([
            '@validate:toolkit',
            '@validate:toolkit:local',
            '@composer --working-dir=packages/toolkit check-platform-reqs',
            '@composer --working-dir=packages/toolkit check',
            '@audit:toolkit',
            '@audit:toolkit:local',
        ], $manifest['scripts']['check:toolkit']);
    }
}
