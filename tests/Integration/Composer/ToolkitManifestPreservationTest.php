<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Composer;

use NomadRelay\Monorepo\Tests\Support\Composer\ToolkitManifestTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

/**
 * Checks that generation preserves public bytes and unrelated settings.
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

    /**
     * Verifies that only the Core constraint and local repository change.
     *
     * @param array<string, mixed> $sections
     */
    #[DataProvider('publicManifestSectionsProvider')]
    public function testPreservesPublicManifestSections(array $sections): void
    {
        [
            'publicBefore' => $original,
            'publicAfter' => $after,
            'localBefore' => $localJson,
        ] = $this->generateLocalManifest($sections);

        $this->assertSame($original, $after);

        $expected = json_decode($original, flags: JSON_THROW_ON_ERROR);
        $actual = json_decode($localJson, flags: JSON_THROW_ON_ERROR);

        $expected->require->{'lakamark/nomad-relay-core'} = 'dev-main';
        unset($actual->repositories);

        // Keep empty JSON objects distinct from empty lists.
        $this->assertSame(
            json_encode($expected, JSON_THROW_ON_ERROR),
            json_encode($actual, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * Provides public settings unrelated to local Core resolution.
     *
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function publicManifestSectionsProvider(): iterable
    {
        yield 'production dependencies' => [[
            'require' => ['symfony/console' => '^8.2', 'twig/twig' => '^3.32.1'],
        ]];

        yield 'development dependencies' => [[
            'require-dev' => ['phpunit/phpunit' => '^13.0', 'phpstan/phpstan' => '^2.0'],
        ]];

        yield 'autoload mappings' => [[
            'autoload' => ['psr-4' => ['NomadRelay\\Toolkit\\' => 'src/']],
            'autoload-dev' => ['psr-4' => ['NomadRelay\\Toolkit\\Tests\\' => 'tests/']],
        ]];

        yield 'script order and descriptions' => [[
            'scripts' => ['check' => ['@test', '@analyse', '@lint'], 'test' => 'phpunit'],
            'scripts-descriptions' => ['check' => 'Run all checks.'],
        ]];

        yield 'platform and boolean settings' => [[
            'config' => [
                'platform' => ['php' => '8.4.1'],
                'sort-packages' => true,
                'allow-plugins' => false,
            ],
        ]];

        yield 'package metadata' => [[
            'type' => 'library',
            'license' => 'MIT',
            'description' => 'Outils de développement à Montréal',
            'keywords' => ['php', 'nomadrelay'],
        ]];

        yield 'empty objects and lists' => [[
            'extra' => ['options' => new stdClass(), 'modules' => []],
        ]];

        yield 'nested data and similar Core references' => [[
            'extra' => [
                'lakamark/nomad-relay-core' => '^0.1.0-alpha.5',
                'settings' => ['enabled' => false, 'retries' => 0, 'fallback' => null],
            ],
        ]];
    }
}
