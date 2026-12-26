<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Composer;

use PHPUnit\Framework\TestCase;

/**
 * Protects the public Toolkit manifest used for standalone installations.
 */
final class ToolkitPublicManifestTest extends TestCase
{
    /**
     * Reject every path repository regardless of its name, URL or platform.
     */
    public function testPublicManifestDoesNotDeclarePathRepositories(): void
    {
        $manifest = $this->readPublicManifest();
        $positions = [];
        $position = 0;

        // Report only one-based positions. Repository names and URLs may contain local paths.
        foreach ($manifest['repositories'] ?? [] as $repository) {
            ++$position;
            if (($repository['type'] ?? null) === 'path') {
                $positions[] = $position;
            }
        }

        $this->assertSame(
            0,
            count($positions),
            'The public Toolkit manifest must not declare path repositories. '
            . 'Affected positions in repositories (starting at 1): ' . implode(', ', $positions),
        );
    }

    /**
     * Prevent the public Core constraint from falling back to dev-main@dev.
     */
    public function testPublicCoreConstraintExcludesDevMainFallback(): void
    {
        $manifest = $this->readPublicManifest();

        $constraint = $manifest['require']['lakamark/nomad-relay-core'] ?? null;
        $this->assertIsString($constraint);
        $this->assertStringNotContainsString(
            'dev-main@dev',
            $constraint,
            'The public Toolkit manifest must not allow dev-main@dev for Core.',
        );
    }

    /**
     * Keep the public Core requirement aligned with the supported release range.
     */
    public function testPublicManifestRequiresSupportedCoreRange(): void
    {
        $manifest = $this->readPublicManifest();

        $this->assertSame(
            '^0.1.0-alpha.5',
            $manifest['require']['lakamark/nomad-relay-core'] ?? null,
            'The public Toolkit manifest must require Core ^0.1.0-alpha.5.',
        );
    }

    /**
     * Read the versioned Toolkit manifest independently of the local Composer configuration.
     *
     * @return array<string, mixed>
     */
    private function readPublicManifest(): array
    {
        $json = file_get_contents(dirname(__DIR__, 3) . '/packages/toolkit/composer.json');
        $this->assertIsString($json);

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }
}
