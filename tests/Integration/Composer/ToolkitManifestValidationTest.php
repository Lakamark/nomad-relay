<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Composer;

use NomadRelay\Monorepo\Tests\Support\Composer\ToolkitManifestTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

/**
 * Checks malformed JSON and invalid Core requirements.
 */
final class ToolkitManifestValidationTest extends ToolkitManifestTestCase
{
    /**
     * A failed refresh must leave both the invalid input and last valid output intact.
     */
    #[DataProvider('invalidJsonProvider')]
    public function testPreservesLastValidManifestAfterInvalidJson(string $invalid): void
    {
        $this->assertRejectedRefreshPreservesFiles($invalid);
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
}
