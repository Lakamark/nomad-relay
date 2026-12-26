<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Composer;

use NomadRelay\Monorepo\Tests\Support\Composer\ToolkitManifestTestCase;

/**
 * Checks that generation preserves the public file byte for byte.
 */
final class ToolkitManifestPreservationTest extends ToolkitManifestTestCase
{
    /**
     * Preserves the exact public JSON bytes, including CRLF and indentation.
     */
    public function testPreservesPublicManifestBytes(): void
    {
        [
            'publicBefore' => $original,
            'publicAfter' => $after,
            'manifest' => $manifest,
        ] = $this->generateLocalManifest();

        $this->assertSame($original, $after);
        $this->assertSame('dev-main', $manifest['require']['lakamark/nomad-relay-core']);
    }
}
