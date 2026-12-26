<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Composer;

use NomadRelay\Monorepo\Composer\ToolkitManifestGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks local Core priority, duplicate paths and unrelated repositories.
 */
final class ToolkitRepositoryTest extends TestCase
{
    /**
     * Registers the sibling Core package as a linked local dependency.
     */
    public function testRegistersLocalCorePathRepository(): void
    {
        $manifest = $this->generateManifest();

        $this->assertArrayHasKey('repositories', $manifest);
        $this->assertCount(1, $manifest['repositories']);

        $repository = $manifest['repositories'][0];

        $this->assertSame('path', $repository['type']);
        $this->assertSame('../core', $repository['url']);
        $this->assertTrue($repository['options']['symlink']);
        $this->assertSame(
            'dev-main',
            $repository['options']['versions']['lakamark/nomad-relay-core'],
        );
    }

    /**
     * Replaces all sibling Core entries with one linked checkout in first position.
     *
     * @param list<array<string, mixed>> $repositories
     * @param list<array<string, mixed>> $remaining
     */
    #[DataProvider('existingCoreRepositoriesProvider')]
    public function testReplacesDuplicateCoreRepositories(array $repositories, array $remaining): void
    {
        $manifest = $this->generateManifest($repositories);


        $actual = $manifest['repositories'];
        $core = array_shift($actual);

        $this->assertSame('path', $core['type']);
        $this->assertSame('../core', $core['url']);
        $this->assertTrue($core['options']['symlink']);
        $this->assertSame('dev-main', $core['options']['versions']['lakamark/nomad-relay-core']);
        $this->assertSame($remaining, $actual);
    }

    /**
     * Covers repeated entries and equivalent relative paths on Windows and Unix.
     *
     * @return iterable<string, array{list<array<string, mixed>>, list<array<string, mixed>>}>
     */
    public static function existingCoreRepositoriesProvider(): iterable
    {
        $core = ['type' => 'path', 'url' => '../core', 'options' => ['symlink' => false]];
        $extension = ['type' => 'path', 'url' => '../core-extensions'];
        $vcs = ['type' => 'vcs', 'url' => '../core'];
        $slash = ['type' => 'path', 'url' => '../core/'];
        $windows = ['type' => 'path', 'url' => '..\\core'];

        yield 'existing Core with outdated options' => [[$core], []];
        yield 'repeated entries around unrelated repositories' => [
            [$core, $extension, $core, $vcs, $core],
            [$extension, $vcs],
        ];
        yield 'trailing slash' => [[$slash], []];
        yield 'Windows separator' => [[$windows], []];
        yield 'mixed spellings preserve unrelated repositories' => [
            [$extension, $slash, $core, $vcs, $windows],
            [$extension, $vcs],
        ];
    }

    /**
     * Keeps the local Core first and preserves the remaining declarations,
     * including their order, names, options and Packagist policy.
     *
     * @param array<array-key, array<string, mixed>|false> $repositories
     */
    #[DataProvider('additionalRepositoriesProvider')]
    public function testPreservesAdditionalRepositories(array $repositories): void
    {
        $manifest = $this->generateManifest($repositories);

        $this->assertArrayHasKey('repositories', $manifest);

        $actual = $manifest['repositories'];

        $this->assertSame(0, array_key_first($actual));
        $this->assertSame('path', $actual[0]['type']);
        $this->assertSame('../core', $actual[0]['url']);

        array_shift($actual);

        $this->assertSame(array_keys($repositories), array_keys($actual));
        $this->assertSame($repositories, $actual);
    }

    /**
     * Provides additional Composer repositories without contacting them.
     *
     * @return iterable<string, array{array<array-key, array<string, mixed>|false>}>
     */
    public static function additionalRepositoriesProvider(): iterable
    {
        $vcs = [
            'type' => 'vcs',
            'url' => 'https://example.org/weather.git',
        ];

        $path = [
            'type' => 'path',
            'url' => '../weather',
            'options' => [
                'symlink' => false,
                'versions' => ['example/weather' => 'dev-local'],
            ],
        ];

        $composer = [
            'type' => 'composer',
            'url' => 'https://packages.example.org',
            'canonical' => false,
            'only' => ['example/*'],
        ];

        $disabled = ['packagist.org' => false];

        yield 'empty list' => [[]];
        yield 'VCS repository' => [[$vcs]];
        yield 'unrelated local path' => [[$path]];
        yield 'filtered Composer repository' => [[$composer]];
        yield 'disabled Packagist' => [[$disabled]];
        yield 'mixed repositories' => [[$vcs, $path, $composer, $disabled]];
        yield 'reverse priority' => [[$composer, $path, $vcs]];
        yield 'similar path with a different package' => [[
            ['type' => 'path', 'url' => '../core-extensions'],
        ]];
        yield 'named repositories with disabled Packagist' => [[
            'weather' => $vcs,
            'internal' => $composer,
            'packagist.org' => false,
        ]];
    }

    /**
     * Generates a minimal manifest in memory with the requested repository order.
     *
     * @param array<array-key, mixed> $repositories
     * @return array<string, mixed>
     */
    private function generateManifest(array $repositories = []): array
    {
        $public = ['require' => ['lakamark/nomad-relay-core' => '^0.1.0-alpha.5']];
        if ($repositories !== []) {
            $public['repositories'] = $repositories;
        }

        $generator = new ToolkitManifestGenerator();
        $json = $generator->generate(json_encode($public, JSON_THROW_ON_ERROR));

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }
}
