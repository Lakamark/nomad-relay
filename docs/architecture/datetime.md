# Strict date and time conversion

Status: provisional internal design reference.

## Observed behavior

PHP DateTimeImmutable::createFromFormat can return an object for an invalid calendar date, such as February 30, with a warning. Symfony DateTimeNormalizer accepted that value in the tested configuration. PHP also accepted noncanonical input such as 2026-2-3 without warnings and normalized the nonexistent Toronto local time 2026-03-08 02:30:00 to 03:30:00 without warnings.

During the autumn overlap, 2026-11-01T01:30:00-04:00 and 2026-11-01T01:30:00-05:00 represent distinct instants separated by 3600 seconds.

## Proposed design

Implement a small StrictDateTimeParser independent of Symfony. Use native PHP parsing, capture getLastErrors immediately, reject false results, warnings and errors, and reject null bytes. For explicitly supported canonical formats, compare the formatted result with the original input. Use explicit timezone configuration and deterministic defaults for omitted fields.

A Symfony denormalizer may delegate to this parser and translate failures into the appropriate Serializer exception. Use the native DateTimeNormalizer with matching format configuration for extraction where appropriate.

The laboratory verified SQL timestamps, date-only values, ISO 8601 offsets, microseconds and SQLite TEXT round trips. This does not establish support for arbitrary PHP format directives or DBAL date types.

## Timezone policy

UTC is a candidate default for stored instants, not a mandatory Core policy. Civil dates and recurring events have different semantics. An explicit offset disambiguates repeated local hours; a round-trip comparison alone does not. Define the handling of ambiguous local times before claiming strict instant conversion. An input offset can override the supplied timezone in native parsing.

## TDD requirements

Cover valid dates, leap years, invalid calendar values, malformed input, null bytes, canonical formatting, explicit offsets, microseconds, timezone defaults, spring gaps and autumn overlaps. Test normalization symmetry and document supported formats and exceptions. Avoid relying solely on either Symfony or native PHP validation.

No production parser is implemented by this document.
