<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console\Formatter;

use NomadRelay\Toolkit\Console\Formatter\DiagnosticMessageFormatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests diagnostic message formatting independently
 * of command execution and console rendering.
 */
#[CoversClass(DiagnosticMessageFormatter::class)]
final class DiagnosticMessageFormatterTest extends TestCase
{
    /**
     * Verifies that incomplete terminal sequences, hyperlinks,
     * malformed UTF-8 and control-only messages are handled
     * without exposing terminal instructions.
     */
    #[DataProvider('terminalMessageProvider')]
    public function testFormatsTerminalMessages(
        string $message,
        string $expectedMessage,
    ): void {
        $formatter = new DiagnosticMessageFormatter();

        $this->assertSame(
            $expectedMessage,
            $formatter->format($message),
        );
    }

    /**
     * Provides terminal messages and their expected formatted values.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function terminalMessageProvider(): iterable
    {
        // Incomplete terminal sequences.

        yield 'standalone escape character' => [
            "\x1B",
            '',
        ];

        yield 'trailing escape character' => [
            "Service available\x1B",
            'Service available',
        ];

        yield 'incomplete CSI introducer' => [
            "Service available\x1B[",
            'Service available',
        ];

        yield 'incomplete ANSI foreground color' => [
            "Service available\x1B[31",
            'Service available',
        ];

        yield 'incomplete ANSI combined styles' => [
            "Service available\x1B[1;31;",
            'Service available',
        ];

        yield 'incomplete cursor positioning' => [
            "Service available\x1B[10;20",
            'Service available',
        ];

        yield 'incomplete OSC introducer' => [
            "Service available\x1B]",
            'Service available',
        ];

        yield 'unterminated terminal title' => [
            "Service available\x1B]0;Unexpected title",
            'Service available',
        ];

        yield 'unterminated OSC hyperlink' => [
            "Service available\x1B]8;;https://example.com",
            'Service available',
        ];

        // OSC 8 hyperlinks.

        yield 'OSC hyperlink with bell terminator' => [
            "\x1B]8;;https://example.com\x07Documentation\x1B]8;;\x07",
            'Documentation',
        ];

        yield 'OSC hyperlink with string terminator' => [
            "\x1B]8;;https://example.com\x1B\\Documentation\x1B]8;;\x1B\\",
            'Documentation',
        ];

        yield 'OSC hyperlink with identifier' => [
            "\x1B]8;id=weather;https://example.com\x07Weather\x1B]8;;\x07",
            'Weather',
        ];

        yield 'OSC hyperlink embedded in ordinary text' => [
            "Read \x1B]8;;https://example.com\x07the guide\x1B]8;;\x07 today.",
            'Read the guide today.',
        ];

        yield 'OSC hyperlink with sensitive URL parameters' => [
            "\x1B]8;;https://example.com?token=fake-secret\x07Status\x1B]8;;\x07",
            'Status',
        ];

        yield 'OSC hyperlink containing ANSI formatting' => [
            "\x1B]8;;https://example.com\x07\x1B[32mReady\x1B[0m\x1B]8;;\x07",
            'Ready',
        ];

        yield 'OSC hyperlink with empty visible text' => [
            "\x1B]8;;https://example.com\x07\x1B]8;;\x07",
            '',
        ];

        // Invalid UTF-8 sequences.

        yield 'invalid UTF-8 byte' => [
            "\xFF",
            '',
        ];

        yield 'invalid UTF-8 continuation byte' => [
            "\x80",
            '',
        ];

        yield 'truncated UTF-8 sequence' => [
            "\xE2\x82",
            '',
        ];

        yield 'invalid UTF-8 sequence' => [
            "\xC3\x28",
            '',
        ];

        yield 'invalid UTF-8 embedded in text' => [
            "Weather\xFFservice",
            '',
        ];

        yield 'invalid UTF-8 following valid Unicode' => [
            "Température élevée\xFE",
            '',
        ];

        yield 'invalid UTF-8 combined with ANSI formatting' => [
            "\x1B[31mService\xFF unavailable\x1B[0m",
            '',
        ];

        // Control-only messages.

        yield 'null byte only' => [
            "\x00",
            '',
        ];

        yield 'bell only' => [
            "\x07",
            '',
        ];

        yield 'backspace only' => [
            "\x08",
            '',
        ];

        yield 'tab only' => [
            "\t",
            '',
        ];

        yield 'newline only' => [
            "\n",
            '',
        ];

        yield 'Windows line ending only' => [
            "\r\n",
            '',
        ];

        yield 'delete character only' => [
            "\x7F",
            '',
        ];

        yield 'mixed control characters only' => [
            "\x00\x07\x08\t\r\n\x7F",
            '',
        ];

        yield 'Unicode line separator only' => [
            "\u{2028}",
            '',
        ];

        yield 'Unicode paragraph separator only' => [
            "\u{2029}",
            '',
        ];

        // Terminal formatting without visible content.

        yield 'ANSI reset only' => [
            "\x1B[0m",
            '',
        ];

        yield 'ANSI color without visible content' => [
            "\x1B[31m\x1B[0m",
            '',
        ];

        yield 'terminal title without visible content' => [
            "\x1B]0;Unexpected title\x07",
            '',
        ];

        yield 'ANSI sequences and control characters only' => [
            "\x1B[31m\t\r\n\x1B[0m",
            '',
        ];

        // Legitimate content.

        yield 'empty message' => [
            '',
            '',
        ];

        yield 'ordinary message' => [
            'Weather service is available.',
            'Weather service is available.',
        ];

        yield 'preserve accented characters' => [
            'Température élevée à Montréal.',
            'Température élevée à Montréal.',
        ];

        yield 'preserve Unicode symbols' => [
            '23 °C → 25 °C',
            '23 °C → 25 °C',
        ];

        yield 'preserve emoji' => [
            'Weather ☀️',
            'Weather ☀️',
        ];

        yield 'preserve ordinary URL' => [
            'https://example.com/weather',
            'https://example.com/weather',
        ];

        yield 'preserve ordinary square brackets' => [
            'Weather [available]',
            'Weather [available]',
        ];

        yield 'preserve internal spaces' => [
            'Weather   service',
            'Weather   service',
        ];
    }
}
