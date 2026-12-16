<?php

declare(strict_types=1);

namespace NomadRelay\DateTime;

use DateTimeImmutable;
use DateTimeZone;
use NomadRelay\Exception\DateTime\InvalidDateTimeException;

/**
 * Provides strict and deterministic date and time parsing
 * using native PHP APIs.
 *
 * Unlike native parsing alone, this component rejects
 * non-canonical representations, invalid calendar values,
 * ambiguous local times and silent timezone normalization.
 *
 * The implementation is independent of persistence,
 * serialization and application frameworks.
 *
 * @see DateTimeImmutable::createFromFormat()
 * @see DateTimeImmutable::getLastErrors()
 * @see DateTimeZone::getTransitions()
 * @see date_parse_from_format()
 */
final class StrictDateTimeParser
{
    /**
     * Search radius of 48 hours on either side of the parsed instant.
     *
     * This window accommodates conventional daylight saving
     * transitions and large historical offset changes, including
     * transitions approaching or reaching 24 hours.
     *
     * It is a conservative search window rather than a guaranteed
     * upper bound for all possible timezone transitions.
     */
    private const int TRANSITION_SEARCH_RADIUS = 172800;

    /**
     * Directives that provide calendar or time components.
     *
     * Complementary directives such as timezone identifiers,
     * ordinal suffixes and meridiem indicators are not sufficient
     * on their own to construct a meaningful temporal value.
     */
    private const string TEMPORAL_DIRECTIVES = 'dDjlzFmMnYyXxgGhHisuvU';

    /**
     * Native parsing modifiers that are incompatible with
     * the parser's symmetric parsing and formatting contract.
     *
     * These characters remain supported when escaped as literals.
     */
    private const string UNSUPPORTED_PARSING_MODIFIERS = '!|+#?*';

    /**
     * Parses a canonical date and time representation.
     *
     * The format must support symmetric native parsing and
     * formatting and contain at least one temporal directive.
     * Parsing-only modifiers must be escaped when used as literals.
     *
     * Missing components are initialized deterministically using
     * the native reset modifier instead of the current system time.
     *
     * The supplied timezone is used unless the input provides
     * its own timezone information or represents a Unix timestamp.
     *
     * Native parsing diagnostics, round-trip validation and
     * timezone transition checks are combined to reject invalid,
     * ambiguous or silently normalized temporal values.
     *
     * @param string $value The canonical temporal representation.
     * @param string $format The expected native PHP date format.
     * @param DateTimeZone $timezone The fallback timezone.
     *
     * @return DateTimeImmutable The validated temporal value.
     *
     * @throws InvalidDateTimeException If the input or format is
     *                                  invalid, parsing fails,
     *                                  or the resulting date is
     *                                  non-canonical, ambiguous
     *                                  or silently normalized.
     */
    public function parse(
        string $value,
        string $format,
        DateTimeZone $timezone,
    ): DateTimeImmutable {
        if ($format === '') {
            throw new InvalidDateTimeException(
                'The date format must not be empty.',
            );
        }

        // Reject null bytes before native parsing to preserve
        // the public exception contract.
        if (str_contains($value, "\0")) {
            throw new InvalidDateTimeException(
                'The date value must not contain null bytes.',
            );
        }

        if (str_contains($format, "\0")) {
            throw new InvalidDateTimeException(
                'The date format must not contain null bytes.',
            );
        }

        $this->validateFormatDirectives($format);

        $date = DateTimeImmutable::createFromFormat(
            '!' . $format,
            $value,
            $timezone,
        );

        // Capture parsing diagnostics immediately before another
        // date parsing operation can overwrite them.
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
        ) {
            throw new InvalidDateTimeException(
                'Unable to parse the date without warnings or errors.',
            );
        }

        // Reject silent normalization by comparing the parsed
        // representation with the original input.
        if ($date->format($format) !== $value) {
            throw new InvalidDateTimeException(
                'The date value does not match the expected format.',
            );
        }

        $this->validateTimezoneTransitions(
            $date,
            $value,
            $format,
        );

        return $date;
    }

    /**
     * Validates the temporal directives contained in the format.
     *
     * Parsing-only modifiers are rejected because the parser
     * controls its own initialization and requires symmetric
     * parsing and formatting.
     *
     * Escaped characters are treated as literal text.
     *
     * @throws InvalidDateTimeException If the format contains
     *                                  unsupported parsing modifiers
     *                                  or no temporal directives.
     */
    private function validateFormatDirectives(string $format): void
    {
        $length = strlen($format);
        $hasTemporalDirective = false;

        for ($index = 0; $index < $length; ++$index) {
            $character = $format[$index];

            if ($character === '\\') {
                ++$index;

                continue;
            }

            if (str_contains(self::UNSUPPORTED_PARSING_MODIFIERS, $character)) {
                throw new InvalidDateTimeException(
                    'The date format contains an unsupported parsing modifier.',
                );
            }

            if (str_contains(self::TEMPORAL_DIRECTIVES, $character)) {
                $hasTemporalDirective = true;
            }
        }

        if (!$hasTemporalDirective) {
            throw new InvalidDateTimeException(
                'The date format must contain a temporal directive.',
            );
        }
    }

    /**
     * Validates the parsed date against nearby timezone transitions.
     *
     * Backward transitions may produce ambiguous local times,
     * while forward transitions may silently normalize nonexistent
     * local times, including components omitted from the format.
     *
     * @throws InvalidDateTimeException If the local time is ambiguous
     *                                  or silently normalized.
     */
    private function validateTimezoneTransitions(
        DateTimeImmutable $date,
        string $value,
        string $format,
    ): void {
        $timestamp = $date->getTimestamp();
        $timezone = $date->getTimezone();

        $start = $timestamp < PHP_INT_MIN + self::TRANSITION_SEARCH_RADIUS
            ? PHP_INT_MIN
            : $timestamp - self::TRANSITION_SEARCH_RADIUS;

        $end = $timestamp > PHP_INT_MAX - self::TRANSITION_SEARCH_RADIUS
            ? PHP_INT_MAX
            : $timestamp + self::TRANSITION_SEARCH_RADIUS;

        $transitions = $timezone->getTransitions($start, $end);

        if ($transitions === false || count($transitions) < 2) {
            return;
        }

        $previousOffset = $transitions[0]['offset'];

        foreach (array_slice($transitions, 1) as $transition) {
            $currentOffset = $transition['offset'];
            $elapsed = $timestamp - $transition['ts'];

            if ($currentOffset < $previousOffset) {
                $localElapsed = $elapsed + $date->getOffset();

                if (
                    $localElapsed >= $currentOffset
                    && $localElapsed < $previousOffset
                ) {
                    throw new InvalidDateTimeException(
                        'The date value represents an ambiguous local time.',
                    );
                }
            }

            if ($currentOffset > $previousOffset) {
                $duration = $currentOffset - $previousOffset;

                if ($elapsed >= 0 && $elapsed < $duration) {
                    $this->validateLocalNormalization(
                        $date,
                        $value,
                        $format,
                    );
                }
            }

            $previousOffset = $currentOffset;
        }
    }

    /**
     * Detects silent normalization by comparing the original
     * parsed components against the resolved local date and time.
     *
     * Native component parsing does not resolve timezone
     * transitions into a DateTimeImmutable instance. This allows
     * the original local components to be preserved even when
     * the input contains an explicit timezone identifier.
     *
     * @throws InvalidDateTimeException If component parsing fails
     *                                  or local components differ.
     */
    private function validateLocalNormalization(
        DateTimeImmutable $date,
        string $value,
        string $format,
    ): void {
        $components = date_parse_from_format(
            '!' . $format,
            $value,
        );

        if (
            $components['warning_count'] > 0
            || $components['error_count'] > 0
        ) {
            throw new InvalidDateTimeException(
                'Unable to parse the original date components.',
            );
        }

        if (
            $components['year'] !== (int) $date->format('Y')
            || $components['month'] !== (int) $date->format('n')
            || $components['day'] !== (int) $date->format('j')
            || $components['hour'] !== (int) $date->format('G')
            || $components['minute'] !== (int) $date->format('i')
            || $components['second'] !== (int) $date->format('s')
        ) {
            throw new InvalidDateTimeException(
                'The date value represents a nonexistent local time.',
            );
        }
    }
}
