<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Composer;

use NomadRelay\Monorepo\Tests\Support\Composer\ToolkitManifestTestCase;

/**
 * Checks repeated generation and changes to the public manifest.
 */
final class ToolkitManifestRefreshTest extends ToolkitManifestTestCase
{
    /**
     * Regenerates the same local file without accumulating Core repositories.
     */
    public function testRegeneratesIdenticalLocalManifest(): void
    {
        $other = ['type' => 'path', 'url' => '../core-extensions'];
        [
            'publicBefore' => $original,
            'publicAfter' => $after,
            'manifest' => $manifest,
            'localBefore' => $first,
            'localAfter' => $second,
        ] = $this->generateLocalManifest(
            ['repositories' => [$other, ['type' => 'path', 'url' => '../core/']]],
            repeat: true,
        );

        $this->assertSame($original, $after);
        $this->assertSame($first, $second);
        $this->assertCount(2, $manifest['repositories']);
        $this->assertSame('../core', $manifest['repositories'][0]['url']);
        $this->assertSame($other, $manifest['repositories'][1]);
    }

    /**
     * Rebuilds the local manifest from updated public data without stale entries.
     */
    public function testRegeneratesFromUpdatedPublicManifest(): void
    {
        $old = ['type' => 'path', 'url' => '../legacy'];
        $new = ['type' => 'path', 'url' => '../weather'];
        $updated = json_encode([
            'name' => 'lakamark/nomad-relay-toolkit',
            'require' => [
                'php' => '^8.4.1',
                'lakamark/nomad-relay-core' => '^0.1.0-alpha.5',
                'example/weather' => '^2.0',
            ],
            'repositories' => [$new],
            'description' => 'Updated toolkit',
        ], JSON_THROW_ON_ERROR) . "\r\n";

        [
            'publicAfter' => $after,
            'manifest' => $first,
            'localAfter' => $second,
        ] = $this->generateLocalManifest(
            [
                'require' => ['example/legacy' => '^1.0'],
                'repositories' => [$old],
                'description' => 'Original toolkit',
                'scripts' => ['legacy' => 'php legacy.php'],
            ],
            updatedPublic: $updated,
        );

        $this->assertSame('^1.0', $first['require']['example/legacy']);
        $this->assertSame($old, $first['repositories'][1]);
        $this->assertArrayHasKey('scripts', $first);
        $this->assertSame($updated, $after);
        $this->assertIsString($second);

        $actual = json_decode($second, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Updated toolkit', $actual['description']);
        $this->assertSame('^2.0', $actual['require']['example/weather']);
        $this->assertArrayNotHasKey('example/legacy', $actual['require']);
        $this->assertArrayNotHasKey('scripts', $actual);
        $this->assertSame('dev-main', $actual['require']['lakamark/nomad-relay-core']);
        $this->assertSame('../core', $actual['repositories'][0]['url']);
        $this->assertSame([$first['repositories'][0], $new], $actual['repositories']);
    }
}
