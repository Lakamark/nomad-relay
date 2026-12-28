<?php

declare(strict_types=1);

namespace NomadRelay\Configuration;

use Dotenv\Parser\EntryParser;
use Dotenv\Parser\Lines;
use Dotenv\Parser\Value;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use SensitiveParameter;

/**
 * Parse one file without consulting the process or another file.
 * Limits count resolved bytes, including overwritten assignments.
 *
 * @internal
 */
final readonly class EnvironmentFileParser
{
    private const int MAX_VALUE_BYTES = 65536;
    private const int MAX_TOTAL_BYTES = 1048576;
    private const int MAX_MARKERS = 256;

    /**
     * Restrict assignments to the application's registered names.
     */
    public function __construct(private EnvironmentKeys $keys)
    {
    }

    /**
     * Parse logical assignments independently from the process environment.
     * Only earlier declarations in this file can supply an interpolated value.
     *
     * @return array<string, array{value: string, incomplete: bool}>
     * @throws InvalidEnvironmentFileException If an assignment is malformed.
     * @throws InvalidEnvironmentKeyException If a name is unregistered.
     */
    public function parse(
        #[SensitiveParameter]
        string $contents,
        #[SensitiveParameter]
        string $path,
    ): array {
        // Check raw bytes before the parser can trim or replace them.
        if (str_contains($contents, "\0")) {
            throw InvalidEnvironmentFileException::nullByte($path);
        }

        if (preg_match('//u', $contents) !== 1) {
            throw InvalidEnvironmentFileException::invalidUtf8($path);
        }

        $entries = [];
        $declared = [];
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $contents));

        foreach (Lines::process($lines) as $line) {
            if (preg_match('/\A[ \t]*(?:export[ \t]+)?[A-Za-z_][A-Za-z0-9_]*=(?![ \t])/', $line) !== 1) {
                throw InvalidEnvironmentFileException::invalidSyntax($path);
            }

            $entry = EntryParser::parse($line)->success()->getOrElse(null);
            $value = $entry?->getValue()->getOrElse(null);

            if ($entry === null || $value === null) {
                throw InvalidEnvironmentFileException::invalidSyntax($path);
            }

            $declared[$entry->getName()] = true;
            $entries[] = [$entry->getName(), $value];
        }

        $variables = [];
        $remaining = self::MAX_TOTAL_BYTES;

        foreach ($entries as [$name, $value]) {
            if (!$this->keys->isAllowed($name)) {
                throw InvalidEnvironmentKeyException::unknownVariable($name, basename($path));
            }

            $variables[$name] = $this->interpolate($value, $variables, $declared, $path, $remaining);
            $remaining -= strlen($variables[$name]['value']);
        }

        return $variables;
    }

    /**
     * Expand active references once, preserving quoted and escaped dollars.
     * The parser reports UTF-8 character positions from right to left.
     *
     * @param array<string, array{value: string, incomplete: bool}> $variables
     * @param array<string, true> $declared
     * @return array{value: string, incomplete: bool}
     * @throws InvalidEnvironmentFileException On invalid syntax, order or size.
     */
    private function interpolate(
        #[SensitiveParameter]
        Value $value,
        #[SensitiveParameter]
        array $variables,
        #[SensitiveParameter]
        array $declared,
        #[SensitiveParameter]
        string $path,
        int $remaining,
    ): array {
        $incomplete = false;
        $budget = min($remaining, self::MAX_VALUE_BYTES);
        $offsets = $value->getVars();

        if (count($offsets) > self::MAX_MARKERS) {
            throw InvalidEnvironmentFileException::expansionLimit($path);
        }

        $text = $value->getChars();
        $end = mb_strlen($text, 'UTF-8');
        $parts = [];
        $pattern = '/\A\$(?:\{([A-Za-z_][A-Za-z0-9_]*)(?::-([^{}$]*))?}|([A-Za-z_][A-Za-z0-9_]*))/u';

        foreach ($offsets as $offset) {
            $part = mb_substr($text, $offset, $end - $offset, 'UTF-8');
            $end = $offset;

            if (preg_match($pattern, $part, $match, PREG_UNMATCHED_AS_NULL) === 1) {
                $name = $match[1] ?? $match[3];
                if (isset($declared[$name]) && !isset($variables[$name])) {
                    throw InvalidEnvironmentFileException::invalidReferenceOrder($path);
                }

                $resolved = $variables[$name]['value'] ?? '';

                // A fallback replaces the entire missing or empty component.
                if ($resolved === '' && $match[2] !== null) {
                    $replacement = $match[2];
                } else {
                    $replacement = $resolved;
                    $incomplete = $incomplete || ($variables[$name]['incomplete'] ?? true);
                }

                $part = $replacement . substr($part, strlen($match[0]));
            } elseif (str_starts_with($part, '${')) {
                throw InvalidEnvironmentFileException::invalidSyntax($path);
            }

            $budget -= strlen($part);

            if ($budget < 0) {
                throw InvalidEnvironmentFileException::expansionLimit($path);
            }

            $parts[] = $part;
        }

        $prefix = mb_substr($text, 0, $end, 'UTF-8');

        if (strlen($prefix) > $budget) {
            throw InvalidEnvironmentFileException::expansionLimit($path);
        }

        $parts[] = $prefix;

        return ['value' => implode('', array_reverse($parts)), 'incomplete' => $incomplete];
    }
}
