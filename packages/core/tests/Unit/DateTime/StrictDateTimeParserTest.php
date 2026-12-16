<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\DateTime;

use DateTimeZone;
use NomadRelay\DateTime\StrictDateTimeParser;
use NomadRelay\Exception\DateTime\InvalidDateTimeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StrictDateTimeParserTest extends TestCase
{
    public function testParsesValidDateTime(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '2026-12-15 09:30:00',
            'Y-m-d H:i:s',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            '2026-12-15 09:30:00',
            $result->format('Y-m-d H:i:s'),
        );
    }

    public function testRejectsInvalidDateTime(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            'invalid-date',
            'Y-m-d H:i:s',
            new DateTimeZone('UTC'),
        );
    }

    /**
     * Ensures that calendar overflow is rejected even when
     * native PHP parsing successfully creates a DateTimeImmutable.
     *
     * PHP may normalize February 30 to March 2 while reporting
     * a warning instead of a parsing failure.
     */
    public function testRejectsCalendarOverflow(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            '2026-02-30 09:30:00',
            'Y-m-d H:i:s',
            new DateTimeZone('UTC'),
        );
    }

    /**
     * Ensures that null bytes are rejected through the parser's
     * public exception contract instead of exposing a native
     * PHP ValueError to the caller.
     */
    public function testRejectsNullBytes(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            "2026-12-15 09:30:00\0",
            'Y-m-d H:i:s',
            new DateTimeZone('UTC'),
        );
    }

    public function testRejectsNullBytesInFormat(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessageIs(
            'The date format must not contain null bytes.',
        );

        $parser->parse(
            '2026-12-15 09:30:00',
            "Y-m-d H:i:s\0",
            new DateTimeZone('UTC'),
        );
    }

    public function testRejectsEmptyFormat(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            '',
            '',
            new DateTimeZone('UTC'),
        );
    }

    public function testRejectsNonCanonicalDate(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            '2026-2-3',
            'Y-m-d',
            new DateTimeZone('UTC'),
        );
    }

    public function testUsesProvidedTimezone(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '2026-12-15 09:30:00',
            'Y-m-d H:i:s',
            new DateTimeZone('America/Toronto'),
        );

        $this->assertSame(
            'America/Toronto',
            $result->getTimezone()->getName(),
        );

        $this->assertSame(
            '2026-12-15 14:30:00',
            $result
                ->setTimezone(new DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s'),
        );
    }

    public function testExplicitOffsetOverridesProvidedTimezone(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '2026-12-15T09:30:00-05:00',
            'Y-m-d\TH:i:sP',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            '-05:00',
            $result->format('P'),
        );

        $this->assertSame(
            '2026-12-15 14:30:00',
            $result
                ->setTimezone(new DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s'),
        );
    }

    /**
     * PHP may silently normalize nonexistent local times
     * during daylight saving transitions without reporting
     * warnings or errors.
     *
     * Round-trip validation must reject this normalization.
     */
    public function testRejectsNonexistentLocalTime(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            '2026-03-08 02:30:00',
            'Y-m-d H:i:s',
            new DateTimeZone('America/Toronto'),
        );
    }

    /**
     * During a backward daylight saving transition, the same
     * local time may represent two distinct instants.
     *
     * Round-trip validation alone cannot detect this ambiguity.
     */
    public function testRejectsAmbiguousLocalTime(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            '2026-11-01 01:30:00',
            'Y-m-d H:i:s',
            new DateTimeZone('America/Toronto'),
        );
    }

    public function testExplicitOffsetsDisambiguateLocalTime(): void
    {
        $parser = new StrictDateTimeParser();
        $timezone = new DateTimeZone('America/Toronto');
        $format = 'Y-m-d\TH:i:sP';

        $first = $parser->parse(
            '2026-11-01T01:30:00-04:00',
            $format,
            $timezone,
        );

        $second = $parser->parse(
            '2026-11-01T01:30:00-05:00',
            $format,
            $timezone,
        );

        $this->assertSame(
            3600,
            $second->getTimestamp() - $first->getTimestamp(),
        );
    }

    /**
     * Not all backward timezone transitions repeat a full hour.
     * Lord Howe Island uses a thirty-minute seasonal offset change.
     */
    public function testRejectsThirtyMinuteAmbiguousLocalTime(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            '2026-04-05 01:45:00',
            'Y-m-d H:i:s',
            new DateTimeZone('Australia/Lord_Howe'),
        );
    }

    public function testPreservesMicroseconds(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '2026-12-15 09:30:00.123456',
            'Y-m-d H:i:s.u',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            '123456',
            $result->format('u'),
        );

        $this->assertSame(
            '2026-12-15 09:30:00.123456',
            $result->format('Y-m-d H:i:s.u'),
        );
    }

    public function testParsesDateOnlyWithDeterministicTime(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '2026-12-15',
            'Y-m-d',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            '2026-12-15 00:00:00.000000',
            $result->format('Y-m-d H:i:s.u'),
        );
    }

    public function testRejectsLiteralOnlyFormat(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            'ABC',
            '\A\B\C',
            new DateTimeZone('UTC'),
        );
    }

    public function testParsesUnixTimestamp(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '1767225600',
            'U',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            1767225600,
            $result->getTimestamp(),
        );

        $this->assertSame(
            '2026-01-01 00:00:00',
            $result->format('Y-m-d H:i:s'),
        );
    }

    public function testUnixTimestampIsIndependentOfProvidedTimezone(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '1767225600',
            'U',
            new DateTimeZone('America/Toronto'),
        );

        $this->assertSame(
            1767225600,
            $result->getTimestamp(),
        );

        $this->assertSame(
            '+00:00',
            $result->format('P'),
        );
    }

    public function testParsesNegativeUnixTimestamp(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '-1',
            'U',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(-1, $result->getTimestamp());

        $this->assertSame(
            '1969-12-31 23:59:59',
            $result->format('Y-m-d H:i:s'),
        );
    }

    public function testRejectsTimezoneOnlyFormat(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessageIs(
            'The date format must contain a temporal directive.',
        );

        $parser->parse(
            '+00:00',
            'P',
            new DateTimeZone('UTC'),
        );
    }

    public function testRejectsExplicitResetModifier(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessageIs(
            'The date format contains an unsupported parsing modifier.',
        );

        $parser->parse(
            '2026-12-15',
            '!Y-m-d',
            new DateTimeZone('UTC'),
        );
    }

    public function testRejectsEscapedTemporalDirectiveOnly(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessageIs(
            'The date format must contain a temporal directive.',
        );

        $parser->parse(
            'Y-m-d',
            '\Y-\m-\d',
            new DateTimeZone('UTC'),
        );
    }

    public function testRejectsOrdinalSuffixOnlyFormat(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessageIs(
            'The date format must contain a temporal directive.',
        );

        $parser->parse(
            'st',
            'S',
            new DateTimeZone('UTC'),
        );
    }

    public function testAcceptsOrdinalSuffixInCompleteDate(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '15th December 2026',
            'jS F Y',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            '2026-12-15 00:00:00',
            $result->format('Y-m-d H:i:s'),
        );
    }

    public function testRejectsIncorrectOrdinalSuffix(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessageIs(
            'The date value does not match the expected format.',
        );

        $parser->parse(
            '15st December 2026',
            'jS F Y',
            new DateTimeZone('UTC'),
        );
    }

    public function testParsesTimeOnlyWithDeterministicDate(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '09:30:45',
            'H:i:s',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            '1970-01-01 09:30:45.000000',
            $result->format('Y-m-d H:i:s.u'),
        );
    }

    /**
     * A date-only format may hide silent normalization when
     * midnight does not exist in the supplied timezone.
     */
    public function testRejectsDateWithNonexistentMidnight(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            '2018-11-04',
            'Y-m-d',
            new DateTimeZone('America/Sao_Paulo'),
        );
    }

    public function testAcceptsValidTimeAfterForwardTransition(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '2018-11-04 01:00:00',
            'Y-m-d H:i:s',
            new DateTimeZone('America/Sao_Paulo'),
        );

        $this->assertSame(
            '2018-11-04 01:00:00',
            $result->format('Y-m-d H:i:s'),
        );

        $this->assertSame('-02:00', $result->format('P'));
    }

    /**
     * An embedded timezone identifier may override the UTC
     * reference timezone and hide silent local normalization.
     */
    public function testRejectsNonexistentMidnightWithEmbeddedTimezone(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            '2018-11-04 America/Sao_Paulo',
            'Y-m-d e',
            new DateTimeZone('UTC'),
        );
    }

    public function testAcceptsValidTimeWithEmbeddedTimezone(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '2018-11-04 01:30:00 America/Sao_Paulo',
            'Y-m-d H:i:s e',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            '2018-11-04 01:30:00',
            $result->format('Y-m-d H:i:s'),
        );

        $this->assertSame(
            'America/Sao_Paulo',
            $result->getTimezone()->getName(),
        );

        $this->assertSame('-02:00', $result->format('P'));
    }

    #[DataProvider('nonTemporalDirectiveProvider')]
    public function testRejectsNonTemporalDirectiveOnly(
        string $value,
        string $format,
    ): void {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessageIs(
            'The date format must contain a temporal directive.',
        );

        $parser->parse(
            $value,
            $format,
            new DateTimeZone('UTC'),
        );
    }

    /**
     * Day-of-year parsing may require calendar resolution before
     * the original components can be compared with the resolved date.
     */
    public function testAcceptsDayOfYearAfterForwardTransition(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            '2018-307 01:30:00',
            'Y-z H:i:s',
            new DateTimeZone('America/Sao_Paulo'),
        );

        $this->assertSame(
            '2018-11-04 01:30:00',
            $result->format('Y-m-d H:i:s'),
        );

        $this->assertSame('-02:00', $result->format('P'));
    }

    public function testParsesMaximumUnixTimestamp(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            (string) PHP_INT_MAX,
            'U',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            PHP_INT_MAX,
            $result->getTimestamp(),
        );
    }

    #[DataProvider('ambiguousIntervalBoundaryProvider')]
    public function testRejectsAmbiguousIntervalBoundaries(
        string $value,
    ): void {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            $value,
            'Y-m-d H:i:s',
            new DateTimeZone('America/Toronto'),
        );
    }

    #[DataProvider('unambiguousIntervalBoundaryProvider')]
    public function testAcceptsUnambiguousIntervalBoundaries(
        string $value,
        string $expectedOffset,
    ): void {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            $value,
            'Y-m-d H:i:s',
            new DateTimeZone('America/Toronto'),
        );

        $this->assertSame(
            $value,
            $result->format('Y-m-d H:i:s'),
        );

        $this->assertSame(
            $expectedOffset,
            $result->format('P'),
        );
    }

    #[DataProvider('unsupportedParsingModifierProvider')]
    public function testRejectsUnsupportedParsingModifiers(
        string $format,
    ): void {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessageIs(
            'The date format contains an unsupported parsing modifier.',
        );

        $parser->parse(
            '2026-12-15',
            $format,
            new DateTimeZone('UTC'),
        );
    }

    #[DataProvider('escapedParsingModifierProvider')]
    public function testAcceptsEscapedParsingModifiers(
        string $value,
        string $format,
    ): void {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            $value,
            $format,
            new DateTimeZone('UTC'),
        );

        $this->assertSame($value, $result->format($format));

        $this->assertSame(
            '2026-12-15 00:00:00',
            $result->format('Y-m-d H:i:s'),
        );
    }

    public function testParsesMinimumUnixTimestamp(): void
    {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            (string) PHP_INT_MIN,
            'U',
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            PHP_INT_MIN,
            $result->getTimestamp(),
        );
    }

    /**
     * Historical timezone changes may skip an entire calendar
     * day rather than a conventional daylight saving interval.
     */
    public function testRejectsSkippedCalendarDay(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);

        $parser->parse(
            '2011-12-30',
            'Y-m-d',
            new DateTimeZone('Pacific/Apia'),
        );
    }

    /**
     * Historical backward offset transitions may repeat
     * almost an entire calendar day.
     */
    public function testRejectsHistoricalLargeBackwardTransition(): void
    {
        $parser = new StrictDateTimeParser();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessageIs(
            'The date value represents an ambiguous local time.',
        );

        $parser->parse(
            '1969-09-30 12:00:00',
            'Y-m-d H:i:s',
            new DateTimeZone('Pacific/Kwajalein'),
        );
    }

    #[DataProvider('meridiemFormatProvider')]
    public function testParsesMeridiemFormat(
        string $value,
        string $format,
        string $expected,
    ): void {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            $value,
            $format,
            new DateTimeZone('UTC'),
        );

        $this->assertSame(
            $expected,
            $result->format('Y-m-d H:i:s'),
        );
    }

    #[DataProvider('weekdayFormatProvider')]
    public function testAcceptsWeekdayAfterForwardTransition(
        string $value,
        string $format,
    ): void {
        $parser = new StrictDateTimeParser();

        $result = $parser->parse(
            $value,
            $format,
            new DateTimeZone('America/Sao_Paulo'),
        );

        $this->assertSame(
            '2018-11-04 01:30:00',
            $result->format('Y-m-d H:i:s'),
        );

        $this->assertSame('-02:00', $result->format('P'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ambiguousIntervalBoundaryProvider(): iterable
    {
        yield 'inclusive lower boundary' => [
            '2026-11-01 01:00:00',
        ];

        yield 'last ambiguous second' => [
            '2026-11-01 01:59:59',
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unambiguousIntervalBoundaryProvider(): iterable
    {
        yield 'before ambiguous interval' => [
            '2026-11-01 00:59:59',
            '-04:00',
        ];

        yield 'after ambiguous interval' => [
            '2026-11-01 02:00:00',
            '-05:00',
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsupportedParsingModifierProvider(): iterable
    {
        yield 'reset modifier' => ['!Y-m-d'];
        yield 'reset unparsed fields' => ['Y-m-d|'];
        yield 'trailing data' => ['Y-m-d+'];
        yield 'flexible separator' => ['Y#m#d'];
        yield 'single byte wildcard' => ['Y-m-d?'];
        yield 'multiple byte wildcard' => ['Y-m-d*'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function escapedParsingModifierProvider(): iterable
    {
        yield 'escaped reset' => ['2026-12-15!', 'Y-m-d\!'];
        yield 'escaped pipe' => ['2026-12-15|', 'Y-m-d\|'];
        yield 'escaped plus' => ['2026-12-15+', 'Y-m-d\+'];
        yield 'escaped hash' => ['2026-12-15#', 'Y-m-d\#'];
        yield 'escaped question mark' => ['2026-12-15?', 'Y-m-d\?'];
        yield 'escaped asterisk' => ['2026-12-15*', 'Y-m-d\*'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function nonTemporalDirectiveProvider(): iterable
    {
        yield 'ISO day of week' => ['4', 'N'];
        yield 'numeric day of week' => ['4', 'w'];
        yield 'number of days in month' => ['31', 't'];
        yield 'ISO week-numbering year' => ['1970', 'o'];
        yield 'lowercase meridiem' => ['am', 'a'];
        yield 'uppercase meridiem' => ['AM', 'A'];
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function meridiemFormatProvider(): iterable
    {
        yield 'lowercase morning' => [
            '2026-12-15 09:30 am',
            'Y-m-d h:i a',
            '2026-12-15 09:30:00',
        ];

        yield 'uppercase afternoon' => [
            '2026-12-15 09:30 PM',
            'Y-m-d h:i A',
            '2026-12-15 21:30:00',
        ];

        yield 'midnight' => [
            '2026-12-15 12:00 AM',
            'Y-m-d h:i A',
            '2026-12-15 00:00:00',
        ];

        yield 'noon' => [
            '2026-12-15 12:00 PM',
            'Y-m-d h:i A',
            '2026-12-15 12:00:00',
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function weekdayFormatProvider(): iterable
    {
        yield 'short weekday' => [
            'Sun 2018-11-04 01:30:00',
            'D Y-m-d H:i:s',
        ];

        yield 'full weekday' => [
            'Sunday 2018-11-04 01:30:00',
            'l Y-m-d H:i:s',
        ];
    }
}
