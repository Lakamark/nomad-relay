<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Composer;

use JsonException;
use NomadRelay\Monorepo\Composer\ToolkitManifestGenerator;
use NomadRelay\Monorepo\Tests\Fixtures\Composer\InvalidJsonProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

/**
 * Checks malformed JSON and invalid Core requirements.
 */
final class ToolkitManifestValidationTest extends TestCase
{
    /**
     * Rejects malformed JSON before any transformation.
     */
    #[DataProviderExternal(InvalidJsonProvider::class, 'invalidJsonProvider')]
    public function testRejectsInvalidJson(string $invalid): void
    {
        $this->expectException(JsonException::class);
        (new ToolkitManifestGenerator())->generate($invalid);
    }

    /**
     * Rejects valid JSON objects that cannot supply a usable Core requirement.
     */
    #[DataProvider('invalidManifestStructureProvider')]
    public function testRejectsInvalidManifestStructure(string $invalid): void
    {
        $this->assertInstanceOf(stdClass::class, json_decode($invalid, flags: JSON_THROW_ON_ERROR));
        $this->expectException(RuntimeException::class);
        (new ToolkitManifestGenerator())->generate($invalid);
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
