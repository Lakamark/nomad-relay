<?php

declare(strict_types=1);

namespace NomadRelay\Diagnostic;

use NomadRelay\Exception\Diagnostic\InvalidDiagnosticCodeException;
use NomadRelay\Exception\Diagnostic\InvalidDiagnosticMessageException;

/**
 * Represents the immutable outcome of a diagnostic inspection.
 *
 * Each result provides a severity level, a machine-readable
 * code and a human-readable message.
 */
final readonly class DiagnosticResult
{
    /**
     * Matches dot-separated diagnostic identifiers containing
     * at least two lowercase segments.
     */
    private const string CODE_PATTERN =
        '/\A[a-z][a-z0-9_-]*(?:\.[a-z][a-z0-9_-]*)+\z/';

    /**
     * Creates an immutable diagnostic result.
     *
     * @throws InvalidDiagnosticCodeException If the code is invalid.
     * @throws InvalidDiagnosticMessageException If the message is empty.
     */
    private function __construct(
        public DiagnosticSeverity $severity,
        public string $code,
        public string $message,
    ) {
        $this->validateCode($code);
        $this->validateMessage($message);
    }

    /**
     * Creates a successful diagnostic result.
     *
     * @param string $code Machine-readable diagnostic identifier.
     * @param string $message Human-readable diagnostic message.
     */
    public static function success(
        string $code,
        string $message,
    ): self {
        return new self(
            severity: DiagnosticSeverity::Success,
            code: $code,
            message: $message,
        );
    }

    /**
     * Creates an informational diagnostic result.
     *
     * @param string $code Machine-readable diagnostic identifier.
     * @param string $message Human-readable diagnostic message.
     */
    public static function info(
        string $code,
        string $message,
    ): self {
        return new self(
            severity: DiagnosticSeverity::Info,
            code: $code,
            message: $message,
        );
    }

    /**
     * Creates a warning diagnostic result.
     *
     * @param string $code Machine-readable diagnostic identifier.
     * @param string $message Human-readable diagnostic message.
     */
    public static function warning(
        string $code,
        string $message,
    ): self {
        return new self(
            severity: DiagnosticSeverity::Warning,
            code: $code,
            message: $message,
        );
    }

    /**
     * Creates an error diagnostic result.
     *
     * @param string $code Machine-readable diagnostic identifier.
     * @param string $message Human-readable diagnostic message.
     */
    public static function error(
        string $code,
        string $message,
    ): self {
        return new self(
            severity: DiagnosticSeverity::Error,
            code: $code,
            message: $message,
        );
    }

    /**
     * Validates the diagnostic identifier format.
     *
     * @throws InvalidDiagnosticCodeException If the code is invalid.
     */
    private function validateCode(string $code): void
    {
        if (preg_match(self::CODE_PATTERN, $code) !== 1) {
            throw new InvalidDiagnosticCodeException(
                'Diagnostic codes must contain at least two dot-separated '
                . 'segments beginning with a lowercase letter and containing '
                . 'only lowercase letters, digits, hyphens or underscores.',
            );
        }
    }

    /**
     * Ensures that the diagnostic message contains meaningful content.
     *
     * @throws InvalidDiagnosticMessageException If the message is empty.
     */
    private function validateMessage(string $message): void
    {
        if (trim($message) === '') {
            throw new InvalidDiagnosticMessageException(
                'Diagnostic messages must not be empty.',
            );
        }
    }
}
