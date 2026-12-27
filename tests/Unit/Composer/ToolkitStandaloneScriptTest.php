<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Composer;

use PHPUnit\Framework\TestCase;

/**
 * Checks the dedicated Composer entry point for standalone Toolkit tests.
 */
final class ToolkitStandaloneScriptTest extends TestCase
{
    /**
     * Run public dependency checks before the isolated Toolkit
     * installation suite, excluding standalone Skeleton tests.
     */
    public function testStandaloneCommandRunsPublicChecksThenInstallationSuite(): void
    {
        $json = file_get_contents(dirname(__DIR__, 3) . '/composer.json');
        $this->assertIsString($json);

        $manifest = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(
            [
                '@test:monorepo:unit --filter ToolkitPublic',
                '@php packages/toolkit/vendor/bin/phpunit --no-configuration '
                . '--bootstrap tests/bootstrap.php --do-not-record-test-run-history '
                . 'tests/Standalone/Composer',
            ],
            $manifest['scripts']['test:toolkit:standalone'] ?? null,
            'The standalone command must run public checks followed by the isolated Toolkit installation suite.',
        );
    }
    /**
     * Keep standalone installations out of routine monorepo test discovery.
     */
    public function testMonorepoSuiteOnlyDiscoversUnitAndIntegrationDirectories(): void
    {
        $json = file_get_contents(dirname(__DIR__, 3) . '/composer.json');
        $this->assertIsString($json);
        $manifest = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(
            '@php packages/toolkit/vendor/bin/phpunit --no-configuration '
            . '--bootstrap tests/bootstrap.php --do-not-record-test-run-history '
            . 'tests/Unit tests/Integration',
            $manifest['scripts']['test:monorepo'] ?? null,
            'Routine monorepo checks must exclude standalone installation tests.',
        );
    }
}
