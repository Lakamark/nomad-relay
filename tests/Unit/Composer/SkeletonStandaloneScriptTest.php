<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Composer;

use PHPUnit\Framework\TestCase;

/**
 * Verifies the separation between public Skeleton application
 * tests and internal monorepo validation.
 *
 * Applications created from the Skeleton must remain independently
 * testable without requiring access to the monorepo.
 */
final class SkeletonStandaloneScriptTest extends TestCase
{
    /**
     * Ensure application tests are delegated to the Skeleton's
     * own Composer test script.
     */
    public function testApplicationTestsUseSkeletonComposerScript(): void
    {
        $scripts = $this->readComposerScripts('composer.json');

        $this->assertSame(
            '@composer --working-dir=packages/skeleton test',
            $scripts['test:skeleton'] ?? null,
            'Application tests must use the Skeleton Composer test script.',
        );
    }

    /**
     * Ensure internal validation runs HTTP and console smoke checks
     * before executing the isolated Skeleton test suite.
     *
     * The standalone suite must use the Skeleton PHPUnit executable
     * and its dedicated monorepo bootstrap.
     */
    public function testStandaloneCommandRunsSmokeAndInternalTests(): void
    {
        $scripts = $this->readComposerScripts('composer.json');

        $this->assertSame(
            [
                '@php tests/Standalone/Skeleton/smoke.php',
                '@php packages/skeleton/vendor/bin/phpunit --no-configuration '
                . '--bootstrap tests/Standalone/Skeleton/bootstrap.php '
                . '--do-not-record-test-run-history tests/Standalone/Skeleton',
            ],
            $scripts['test:skeleton:standalone'] ?? null,
            'Standalone validation must run smoke checks followed by isolated Skeleton tests.',
        );
    }

    /**
     * Ensure complete Skeleton validation includes application
     * quality checks followed by internal standalone tests.
     */
    public function testSkeletonChecksIncludeStandaloneTests(): void
    {
        $scripts = $this->readComposerScripts('composer.json');

        $this->assertSame(
            [
                '@composer --working-dir=packages/skeleton check',
                '@test:skeleton:standalone',
            ],
            $scripts['check:skeleton'] ?? null,
            'Skeleton quality checks must include internal standalone validation.',
        );
    }

    /**
     * Ensure developers can run application tests directly from
     * an independently installed Skeleton.
     *
     * The public test command must rely exclusively on the local
     * PHPUnit executable and application configuration.
     */
    public function testApplicationTestsRemainIndependentFromMonorepo(): void
    {
        $scripts = $this->readComposerScripts(
            'packages/skeleton/composer.json'
        );

        $this->assertSame(
            '@php vendor/bin/phpunit',
            $scripts['test'] ?? null,
            'Public Skeleton tests must remain independent from the monorepo.',
        );
    }

    /**
     * Read the Composer scripts declared in a repository manifest.
     *
     * Paths are resolved relative to the monorepo root to keep
     * tests independent from the current working directory.
     *
     * @param string $relativePath Path to the Composer manifest.
     *
     * @return array<string, mixed>
     */
    private function readComposerScripts(string $relativePath): array
    {
        $path = dirname(__DIR__, 3) . '/' . $relativePath;

        $this->assertFileExists($path);

        $contents = file_get_contents($path);

        $this->assertIsString($contents);

        $manifest = json_decode(
            $contents,
            true,
            flags: JSON_THROW_ON_ERROR
        );

        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('scripts', $manifest);
        $this->assertIsArray($manifest['scripts']);

        return $manifest['scripts'];
    }
}
