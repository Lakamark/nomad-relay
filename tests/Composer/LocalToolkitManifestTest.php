<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Composer;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Tests local Composer manifest generation outside the distributed packages.
 */
final class LocalToolkitManifestTest extends TestCase
{
    /**
     * Preserves the exact public JSON bytes, including CRLF and indentation.
     */
    public function testPreservesPublicManifestBytes(): void
    {
        [$original, $after, $manifest] = $this->generateLocalManifest();

        $this->assertSame($original, $after);
        $this->assertSame('dev-main', $manifest['require']['lakamark/nomad-relay-core']);
    }

    /**
     * Registers the sibling Core package as a linked local dependency.
     */
    public function testRegistersLocalCorePathRepository(): void
    {
        [, , $manifest] = $this->generateLocalManifest();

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
        [$original, $after, $manifest] = $this->generateLocalManifest(['repositories' => $repositories]);

        $this->assertSame($original, $after);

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
     * Verifies that only the Core constraint and local repository change.
     *
     * @param array<string, mixed> $sections
     */
    #[DataProvider('publicManifestSectionsProvider')]
    public function testPreservesPublicManifestSections(array $sections): void
    {
        [$original, $after, , $localJson] = $this->generateLocalManifest($sections);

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

    /**
     * Keeps the local Core first and preserves the remaining declarations,
     * including their order, names, options and Packagist policy.
     *
     * @param array<array-key, array<string, mixed>|false> $repositories
     */
    #[DataProvider('additionalRepositoriesProvider')]
    public function testPreservesAdditionalRepositories(array $repositories): void
    {
        [$original, $after, $manifest] = $this->generateLocalManifest([
            'repositories' => $repositories,
        ]);

        $this->assertSame($original, $after);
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
     * Regenerates the same local file without accumulating Core repositories.
     */
    public function testRegeneratesIdenticalLocalManifest(): void
    {
        $other = ['type' => 'path', 'url' => '../core-extensions'];
        [$original, $after, $manifest, $first, $second] = $this->generateLocalManifest(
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

        [, $after, $first, , $second] = $this->generateLocalManifest(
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

    /**
     * A failed refresh must leave both the invalid input and last valid output intact.
     */
    #[DataProvider('invalidJsonProvider')]
    public function testPreservesLastValidManifestAfterInvalidJson(string $invalid): void
    {
        $this->assertRejectedRefreshPreservesFiles($invalid);
    }

    /**
     * Rejects valid JSON objects that cannot supply a usable Core requirement.
     */
    #[DataProvider('invalidManifestStructureProvider')]
    public function testRejectsInvalidManifestStructure(string $invalid): void
    {
        $this->assertInstanceOf(stdClass::class, json_decode($invalid, flags: JSON_THROW_ON_ERROR));
        $this->assertRejectedRefreshPreservesFiles($invalid);
    }

    /**
     * Covers missing requirements, incorrect JSON types and blank Core constraints.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidManifestStructureProvider(): iterable
    {
        $base = ['name' => 'lakamark/nomad-relay-toolkit'];
        yield 'missing require' => [json_encode($base, JSON_THROW_ON_ERROR)];

        foreach ([
            'null' => null,
            'boolean' => false,
            'integer' => 42,
            'string' => '^0.1.0-alpha.5',
            'list' => ['lakamark/nomad-relay-core'],
            'empty object' => new stdClass(),
            'missing Core' => ['php' => '^8.4.1'],
        ] as $case => $require) {
            yield 'require: ' . $case => [json_encode($base + ['require' => $require], JSON_THROW_ON_ERROR)];
        }

        foreach ([
            'null' => null,
            'boolean' => true,
            'integer' => 1,
            'float' => 1.5,
            'list' => ['^0.1.0-alpha.5'],
            'object' => ['version' => '^0.1.0-alpha.5'],
            'empty string' => '',
            'spaces only' => '   ',
            'tabs and line breaks' => "\t\r\n",
        ] as $case => $constraint) {
            $require = ['php' => '^8.4.1', 'lakamark/nomad-relay-core' => $constraint];
            yield 'Core constraint: ' . $case => [json_encode($base + ['require' => $require], JSON_THROW_ON_ERROR)];
        }
    }

    /**
     * Checks the actual error stream for sensitive values from rejected manifests.
     *
     * @param non-empty-list<string> $secrets
     */
    #[DataProvider('sensitiveManifestProvider')]
    public function testKeepsSensitiveValuesOutOfStderr(string $invalid, array $secrets): void
    {
        $stderr = $this->assertRejectedRefreshPreservesFiles($invalid);

        foreach ($secrets as $secret) {
            $this->assertStringContainsString($secret, $invalid);
            $this->assertStringNotContainsString($secret, $stderr);
        }
    }

    /**
     * Exercises JSON parsing and requirement validation with synthetic credentials.
     *
     * @return iterable<string, array{string, non-empty-list<string>}>
     */
    public static function sensitiveManifestProvider(): iterable
    {
        $token = 'demo_token_74a29f';
        $password = 'demo-password-83c12';
        $host = 'private-repo.example.invalid';
        $project = 'confidential-project-32';
        $url = "https://reader:{$password}@{$host}/{$project}.git";

        $cases = [
            'API token' => [['config' => ['bearer' => ['api.example.invalid' => $token]]], [$token]],
            'password' => [['config' => ['http-basic' => [
                'auth.example.invalid' => ['username' => 'reader', 'password' => $password],
            ]]], [$password]],
            'private repository URL' => [
                ['repositories' => [['type' => 'vcs', 'url' => $url]]],
                [$url, $host, $project, $password],
            ],
        ];

        foreach ($cases as $case => [$data, $secrets]) {
            $data['require'] = ['lakamark/nomad-relay-core' => '^0.1.0-alpha.5'];
            $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES;
            yield $case . ' in malformed JSON' => [json_encode($data, $flags) . '}', $secrets];

            $data['require']['lakamark/nomad-relay-core'] = null;
            yield $case . ' with invalid Core constraint' => [json_encode($data, $flags), $secrets];
        }
    }

    /**
     * Checks that a failed refresh leaves the public input and previous local output intact.
     * Returns the captured error stream for confidentiality assertions.
     */
    private function assertRejectedRefreshPreservesFiles(string $invalid): string
    {
        [, $after, $manifest, $before, $preserved, $stderr] = $this->generateLocalManifest(
            updatedPublic: $invalid,
            expectedRefreshStatus: 1,
        );

        $this->assertSame('dev-main', $manifest['require']['lakamark/nomad-relay-core']);
        $this->assertSame($invalid, $after);
        $this->assertSame($before, $preserved);

        return $stderr;
    }

    /**
     * Provides malformed JSON documents, including invalid byte sequences.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidJsonProvider(): iterable
    {
        yield 'empty document' => [''];
        yield 'whitespace only' => [" \t\r\n"];
        yield 'truncated object' => ['{"require":{'];
        yield 'missing value' => ['{"require":}'];
        yield 'trailing comma' => ['{"require":{},}'];
        yield 'unquoted key' => ['{require:{}}'];
        yield 'unterminated string' => ['{"name":"toolkit}'];
        yield 'invalid escape' => ['{"name":"bad\q"}'];
        yield 'raw control byte' => ["{\"name\":\"a\x00b\"}"];
        yield 'invalid UTF-8' => ["{\"name\":\"\xC3\x28\"}"];
        yield 'trailing content after valid manifest' => [
            '{"require":{"lakamark/nomad-relay-core":"^0.1.0-alpha.5"}}{}',
        ];
    }

    /**
     * Captures generator errors separately and checks the process exit status.
     */
    private function runGenerator(string $script, string $directory, int $expectedStatus = 0): string
    {
        $process = proc_open([PHP_BINARY, $script, $directory], [2 => ['pipe', 'w']], $pipes, $directory);
        $this->assertIsResource($process);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $this->assertSame($expectedStatus, proc_close($process), (string) $error);

        if ($expectedStatus !== 0) {
            $this->assertNotSame('', trim((string) $error));
        }

        return (string) $error;
    }

    /**
     * Runs the generator in isolation and returns the original bytes,
     * the public file after execution and the decoded and raw local manifest.
     *
     * The sixth element contains STDERR from the refresh, or an empty string.
     *
     * @param array<string, mixed> $sections
     * @param bool $repeat Run again in place and return the second output as the fifth element.
     * @param string|null $updatedPublic Replace the public file before a second execution.
     * @param int $expectedRefreshStatus Expected exit code for the second execution only.
     * @return array{string, string, array<string, mixed>, string, string|null, string}
     */
    private function generateLocalManifest(
        array $sections = [],
        bool $repeat = false,
        ?string $updatedPublic = null,
        int $expectedRefreshStatus = 0,
    ): array {
        $directory = sys_get_temp_dir() . '/nomadrelay-manifest-' . bin2hex(random_bytes(8));
        $this->assertTrue(mkdir($directory, 0700));

        $public = $directory . '/composer.json';
        $local = $directory . '/composer.local.json';

        $json = <<<'JSON'
{
  "name": "lakamark/nomad-relay-toolkit",
  "require": {
    "php": "^8.4.1",
    "lakamark/nomad-relay-core": "^0.1.0-alpha.5"
  }
}
JSON;

        if ($sections !== []) {
            $base = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $json = json_encode(array_replace_recursive($base, $sections), JSON_THROW_ON_ERROR);
        }

        $original = str_replace("\n", "\r\n", str_replace("\r\n", "\n", $json)) . "\r\n";

        try {
            $this->assertSame(strlen($original), file_put_contents($public, $original));
            $this->assertFileDoesNotExist($local);

            $script = dirname(__DIR__, 2) . '/scripts/composer/prepare-toolkit.php';
            $this->assertFileExists($script);

            $this->runGenerator($script, $directory);
            $this->assertFileExists($local);

            $localJson = file_get_contents($local);
            $manifest = json_decode($localJson, true, 512, JSON_THROW_ON_ERROR);
            $second = null;
            $stderr = '';

            if ($repeat || $updatedPublic !== null) {
                $this->assertSame($original, file_get_contents($public));

                if ($updatedPublic !== null) {
                    $this->assertSame(strlen($updatedPublic), file_put_contents($public, $updatedPublic));
                }

                $stderr = $this->runGenerator($script, $directory, $expectedRefreshStatus);
                $second = file_get_contents($local);
            }

            return [$original, file_get_contents($public), $manifest, $localJson, $second, $stderr];
        } finally {
            foreach ([$local, $public] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }

            rmdir($directory);
        }
    }
}
