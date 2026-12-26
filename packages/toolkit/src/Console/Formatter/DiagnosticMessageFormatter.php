<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Console\Formatter;

use Symfony\Component\Console\Formatter\OutputFormatter;

/**
 * Prepares diagnostic messages for console presentation.
 *
 * Removes terminal formatting sequences, normalizes control
 * characters and escapes Symfony Console formatting tags.
 */
final class DiagnosticMessageFormatter
{
    /**
     * Matches complete and unterminated Operating System
     * Command sequences, including terminal titles and hyperlinks.
     */
    private const string OSC_PATTERN =
        '/(?:\x1B]|\x{9D}).*?(?:\x07|\x1B\x5C|\x{9C}|\z)/us';

    /**
     * Matches complete and truncated Control Sequence Introducer
     * sequences, including colors, styles and cursor movement.
     */
    private const string CSI_PATTERN =
        '/(?:\x1B\[|\x{9B})[0-?]*[ -\/]*(?:[@-~]|\z)/u';

    /**
     * Matches an incomplete escape sequence at the end
     * of a diagnostic message.
     */
    private const string TRAILING_ESCAPE_PATTERN =
        '/\x1B\z/u';

    /**
     * Matches messages consisting exclusively of control
     * characters and Unicode line or paragraph separators.
     */
    private const string CONTROL_ONLY_PATTERN =
        '/\A[\p{Cc}\p{Zl}\p{Zp}]+\z/u';

    /**
     * Matches consecutive control characters and Unicode
     * line and paragraph separators.
     */
    private const string CONTROL_CHARACTER_PATTERN =
        '/[\p{Cc}\p{Zl}\p{Zp}]+/u';

    /**
     * Formats a diagnostic message for Symfony Console output.
     *
     * Malformed UTF-8 input produces an empty string.
     */
    public function format(string $message): string
    {
        $message = $this->removeTerminalSequences($message);
        $message = $this->normalizeControlCharacters($message);

        return OutputFormatter::escape($message);
    }

    /**
     * Removes supported terminal escape sequences, including
     * incomplete sequences at the end of the message.
     */
    private function removeTerminalSequences(string $message): string
    {
        return preg_replace(
            [
                self::OSC_PATTERN,
                self::CSI_PATTERN,
                self::TRAILING_ESCAPE_PATTERN,
            ],
            '',
            $message,
        ) ?? '';
    }

    /**
     * Removes control-only messages and replaces embedded
     * control character sequences with a single space.
     *
     * Ordinary spaces and valid Unicode content are preserved.
     */
    private function normalizeControlCharacters(string $message): string
    {
        return preg_replace(
            [
                self::CONTROL_ONLY_PATTERN,
                self::CONTROL_CHARACTER_PATTERN,
            ],
            [
                '',
                ' ',
            ],
            $message,
        ) ?? '';
    }
}
