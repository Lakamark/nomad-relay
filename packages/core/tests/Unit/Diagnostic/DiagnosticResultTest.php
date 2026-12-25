<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Exception\Diagnostic\InvalidDiagnosticCodeException;
use NomadRelay\Exception\Diagnostic\InvalidDiagnosticMessageException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the creation and integrity of diagnostic results.
 */
#[CoversClass(DiagnosticResult::class)]
final class DiagnosticResultTest extends TestCase
{
    /**
     * Verifies that each factory method preserves
     * the expected severity, code and message.
     */
    #[DataProvider('diagnosticResultProvider')]
    public function testCreatesDiagnosticResult(
        string $factory,
        DiagnosticSeverity $expectedSeverity,
        string $code,
        string $message,
    ): void {
        $result = DiagnosticResult::{$factory}(
            code: $code,
            message: $message,
        );

        $this->assertInstanceOf(DiagnosticResult::class, $result);
        $this->assertSame($expectedSeverity, $result->severity);
        $this->assertSame($code, $result->code);
        $this->assertSame($message, $result->message);
    }

    /**
     * Verifies that malformed diagnostic codes are rejected.
     */
    #[DataProvider('invalidDiagnosticCodeProvider')]
    public function testRejectsInvalidDiagnosticCode(string $code): void
    {
        $this->expectException(InvalidDiagnosticCodeException::class);

        DiagnosticResult::success(
            code: $code,
            message: 'Diagnostic message.',
        );
    }

    /**
     * Verifies that valid diagnostic codes are preserved exactly.
     */
    #[DataProvider('validDiagnosticCodeProvider')]
    public function testAcceptsValidDiagnosticCode(string $code): void
    {
        $result = DiagnosticResult::success(
            code: $code,
            message: 'Diagnostic message.',
        );

        $this->assertSame($code, $result->code);
    }

    /**
     * Verifies that empty diagnostic messages are rejected.
     */
    #[DataProvider('invalidDiagnosticMessageProvider')]
    public function testRejectsInvalidDiagnosticMessage(
        string $message,
    ): void {
        $this->expectException(InvalidDiagnosticMessageException::class);

        DiagnosticResult::error(
            code: 'weather.configuration.invalid',
            message: $message,
        );
    }

    /**
     * Verifies that valid diagnostic messages are preserved exactly.
     */
    #[DataProvider('validDiagnosticMessageProvider')]
    public function testPreservesValidDiagnosticMessage(
        string $message,
    ): void {
        $result = DiagnosticResult::info(
            code: 'weather.configuration.valid',
            message: $message,
        );

        $this->assertSame($message, $result->message);
    }

    /**
     * Provides valid diagnostic messages in different formats.
     *
     * @return iterable<string, array{string}>
     */
    public static function validDiagnosticMessageProvider(): iterable
    {
        yield 'standard message' => [
            'Weather configuration is valid.',
        ];

        yield 'UTF-8 message' => [
            'La configuration météo de Montréal est valide.',
        ];

        yield 'Unicode characters' => [
            'Temperature: −12 °C',
        ];

        yield 'leading whitespace' => [
            '  Diagnostic message.',
        ];

        yield 'trailing whitespace' => [
            'Diagnostic message.  ',
        ];

        yield 'multiline message' => [
            "First diagnostic line.\nSecond diagnostic line.",
        ];

        yield 'numeric message' => ['0'];

        yield 'single character' => ['A'];

        yield 'special characters' => [
            'Service "weather" returned HTTP 503.',
        ];
    }

    /**
     * Provides diagnostic messages without meaningful content.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidDiagnosticMessageProvider(): iterable
    {
        yield 'empty message' => [''];

        yield 'spaces only' => ['   '];

        yield 'tabs only' => ["\t\t"];

        yield 'newline only' => ["\n"];

        yield 'carriage return only' => ["\r"];

        yield 'mixed whitespace' => [" \t\r\n "];

        yield 'null byte only' => ["\0"];
    }

    /**
     * Provides valid diagnostic identifiers.
     *
     * @return iterable<string, array{string}>
     */
    public static function validDiagnosticCodeProvider(): iterable
    {
        yield 'minimal identifier' => ['a.b'];

        yield 'standard identifier' => ['weather.available'];

        yield 'multiple segments' => ['weather.configuration.valid'];

        yield 'underscore' => ['route.duplicate_name'];

        yield 'method overlap' => ['route.method_overlap'];

        yield 'hyphen' => ['my-module.cache.expired'];

        yield 'numeric suffix' => ['http2.response.status_404'];

        yield 'community module' => ['lakamark.weather.service.available'];

        yield 'core diagnostic' => ['nomadrelay.container.service_missing'];

        yield 'mixed separators' => ['my-module.cache_v2.available'];
    }

    /**
     * Provides diagnostic factory methods and expected results.
     *
     * @return iterable<string, array{
     *     string,
     *     DiagnosticSeverity,
     *     string,
     *     string
     * }>
     */
    public static function diagnosticResultProvider(): iterable
    {
        yield 'successful diagnostic' => [
            'success',
            DiagnosticSeverity::Success,
            'weather.configuration.valid',
            'Weather configuration is valid.',
        ];

        yield 'informational diagnostic' => [
            'info',
            DiagnosticSeverity::Info,
            'weather.cache.enabled',
            'Weather caching is enabled.',
        ];

        yield 'warning diagnostic' => [
            'warning',
            DiagnosticSeverity::Warning,
            'weather.cache.expired',
            'Weather cache has expired.',
        ];

        yield 'error diagnostic' => [
            'error',
            DiagnosticSeverity::Error,
            'weather.configuration.invalid',
            'Weather configuration is invalid.',
        ];
    }

    /**
     * Provides malformed diagnostic identifiers.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidDiagnosticCodeProvider(): iterable
    {
        yield 'empty code' => [''];

        yield 'whitespace only' => ['   '];

        yield 'missing namespace' => ['weather'];

        yield 'leading separator' => ['.weather'];

        yield 'trailing separator' => ['weather.'];

        yield 'empty segment' => ['weather..invalid'];

        yield 'uppercase namespace' => ['Weather.invalid'];

        yield 'uppercase segment' => ['weather.Invalid'];

        yield 'leading whitespace' => [' weather.invalid'];

        yield 'trailing whitespace' => ['weather.invalid '];

        yield 'embedded whitespace' => ['weather.invalid code'];

        yield 'numeric first segment' => ['123.weather'];

        yield 'numeric second segment' => ['weather.123'];

        yield 'leading underscore' => ['weather._invalid'];

        yield 'leading hyphen' => ['weather.-invalid'];

        yield 'invalid punctuation' => ['weather.invalid!'];

        yield 'namespace separator' => ['weather\\invalid'];

        yield 'forward slash' => ['weather/invalid'];

        yield 'newline' => ["weather.invalid\n"];

        yield 'null byte' => ["weather.invalid\0"];

        yield 'non ASCII characters' => ['météo.configuration'];
    }
}
