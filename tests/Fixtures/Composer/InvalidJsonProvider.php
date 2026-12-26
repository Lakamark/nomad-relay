<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Fixtures\Composer;

/**
 * Shares malformed manifest inputs between generation and validation tests.
 */
final class InvalidJsonProvider
{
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
}
