# Strict date and time conversion

## Overview

NomadRelay Core provides `StrictDateTimeParser`, a deterministic date and time parsing component built on native PHP
APIs.

Native PHP parsing may accept invalid calendar values, noncanonical representations, ambiguous local times, and silently
normalized dates.

The parser combines explicit input validation, native parsing diagnostics, round-trip validation, and timezone
transition inspection to prevent these behaviors.

The component is independent of Symfony Serializer, Doctrine DBAL, and application frameworks.

## Usage

```php
use NomadRelay\DateTime\StrictDateTimeParser;

$parser = new StrictDateTimeParser();

$date = $parser->parse(
    '2026-12-15 09:30:00',
    'Y-m-d H:i:s',
    new DateTimeZone('UTC'),
);
```

The parser returns a validated `DateTimeImmutable` instance.

## Parsing contract

The parser requires:

- A temporal value represented as a string.
- An explicit PHP date format.
- An explicit fallback timezone.

The following conditions are rejected:

- Empty formats.
- Null bytes in the value or format.
- Formats without temporal directives.
- Unsupported parsing modifiers.
- Native parsing failures.
- Native parsing warnings and errors.
- Noncanonical representations.
- Ambiguous local times.
- Detected silent timezone normalization.

The formatted result must exactly match the original input.

For example, `2026-2-3` is rejected when the expected format is `Y-m-d`, even though native PHP parsing may accept it.

## Supported representations

The following representations are covered by the current test suite.

| Representation                  | Format          | Example                               |
|---------------------------------|-----------------|---------------------------------------|
| SQL date and time               | `Y-m-d H:i:s`   | `2026-12-15 09:30:00`                 |
| Calendar date                   | `Y-m-d`         | `2026-12-15`                          |
| Time only                       | `H:i:s`         | `09:30:45`                            |
| Date and time with microseconds | `Y-m-d H:i:s.u` | `2026-12-15 09:30:00.123456`          |
| ISO 8601 with offset            | `Y-m-d\TH:i:sP` | `2026-12-15T09:30:00-05:00`           |
| Unix timestamp                  | `U`             | `1767225600`                          |
| Date with timezone identifier   | `Y-m-d H:i:s e` | `2026-12-15 09:30:00 America/Toronto` |
| Twelve-hour clock               | `Y-m-d h:i A`   | `2026-12-15 09:30 AM`                 |
| Ordinal calendar date           | `jS F Y`        | `15th December 2026`                  |
| Day of year                     | `Y-z H:i:s`     | `2018-307 01:30:00`                   |
| Textual weekday                 | `D Y-m-d H:i:s` | `Sun 2018-11-04 01:30:00`             |

This list describes tested representations rather than an exhaustive guarantee of compatibility with every native PHP
date format.

### Parsing modifiers

The parser controls its own initialization using the native reset modifier.

The following unescaped parsing modifiers are rejected:

| Modifier | Native purpose                     |
|----------|------------------------------------|
| `!`      | Reset date and time components     |
| `\|`     | Reset unparsed components          |
| `+`      | Allow trailing data with a warning |
| `#`      | Match alternative separators       |
| `?`      | Match an arbitrary byte            |
| `*`      | Match a sequence of characters     |

These characters remain supported when escaped as literals.

Complementary directives, such as timezone identifiers, ordinal suffixes, and meridiem indicators, do not satisfy the
temporal directive requirement on their own.

## Deterministic initialization

Missing date and time components are initialized using the native reset modifier instead of the current system date and
time.

For example:

```php
$date = $parser->parse(
    '2026-12-15',
    'Y-m-d',
    new DateTimeZone('UTC'),
);

echo $date->format('Y-m-d H:i:s');
// 2026-12-15 00:00:00
```

A time-only representation uses the Unix epoch calendar date:

```php
$date = $parser->parse(
    '09:30:45',
    'H:i:s',
    new DateTimeZone('UTC'),
);

echo $date->format('Y-m-d H:i:s');
// 1970-01-01 09:30:45
```

These defaults do not depend on the current system clock.

## Timezone resolution

The supplied timezone acts as a fallback when the input does not contain its own timezone information.

An explicit offset or timezone identifier may override the supplied timezone according to native PHP parsing rules.

```php
$date = $parser->parse(
    '2026-12-15T09:30:00-05:00',
    'Y-m-d\TH:i:sP',
    new DateTimeZone('UTC'),
);

echo $date->format('P');
// -05:00
```

Unix timestamps represent absolute instants and are independent of the supplied fallback timezone.

The parser does not automatically convert the resulting object to UTC.

UTC may be selected by applications as a storage convention, but it is not a mandatory NomadRelay Core policy.

Civil dates, recurring events, and absolute instants have different semantics. Applications remain responsible for
choosing an appropriate temporal representation.

## Timezone transitions

### Nonexistent local times

Forward timezone transitions may create intervals in which certain local times do not exist.

For example, `2026-03-08 02:30:00` does not exist in `America/Toronto`.

Native PHP may normalize this value to `03:30:00` without reporting a warning.

The parser rejects this normalization.

### Ambiguous local times

Backward timezone transitions may cause the same local representation to correspond to multiple distinct instants.

For example, `2026-11-01 01:30:00` occurs twice in `America/Toronto`.

The parser rejects ambiguous local times rather than allowing native PHP to select an occurrence implicitly.

An explicit offset can disambiguate the representation:

```php
$first = $parser->parse(
    '2026-11-01T01:30:00-04:00',
    'Y-m-d\TH:i:sP',
    new DateTimeZone('America/Toronto'),
);

$second = $parser->parse(
    '2026-11-01T01:30:00-05:00',
    'Y-m-d\TH:i:sP',
    new DateTimeZone('America/Toronto'),
);

echo $second->getTimestamp() - $first->getTimestamp();
// 3600
```

The transition algorithm uses actual offset differences rather than assuming that every transition lasts one hour.

The test suite includes thirty-minute transitions and large historical offset changes.

### Partial formats

A partial format may hide timezone normalization because omitted components are not included in the round-trip
comparison.

For example, midnight did not exist on November 4, 2018, in `America/Sao_Paulo`.

Native PHP may parse the date-only representation as `01:00:00` while preserving the original calendar date.

The parser inspects nearby forward transitions and compares native parsed components with the resolved local date and
time when necessary.

This additional validation also covers tested representations containing embedded timezone identifiers.

## Error handling

Parsing failures are reported through:

```php
NomadRelay\Exception\DateTime\InvalidDateTimeException
```

Example:

```php
use NomadRelay\DateTime\StrictDateTimeParser;
use NomadRelay\Exception\DateTime\InvalidDateTimeException;

$parser = new StrictDateTimeParser();

try {
    $date = $parser->parse(
        '2026-02-30',
        'Y-m-d',
        new DateTimeZone('UTC'),
    );
} catch (InvalidDateTimeException $exception) {
    // Handle the invalid temporal representation.
}
```

Applications may translate this exception into an appropriate validation, persistence, serialization, or HTTP error.

Exception messages provide diagnostic information and should not be treated as stable machine-readable error codes.

## Implementation notes

The implementation relies on four native PHP APIs:

| API                                     | Responsibility                       |
|-----------------------------------------|--------------------------------------|
| `DateTimeImmutable::createFromFormat()` | Construct the temporal object        |
| `DateTimeImmutable::getLastErrors()`    | Inspect native parsing diagnostics   |
| `DateTimeZone::getTransitions()`        | Inspect nearby timezone transitions  |
| `date_parse_from_format()`              | Inspect original temporal components |

Native parsing diagnostics are captured immediately after object creation.

Timezone transition inspection uses a search radius of 48 hours on either side of the parsed instant.

Search boundaries are protected against integer overflow. Transition comparisons use relative differences instead of
constructing absolute local timestamps.

Additional component parsing is performed conditionally near forward transitions rather than for every parsed value.

## Persistence and serialization

The parser is not coupled to a database driver, ORM, or serializer.

Repositories and hydrators may use it when converting stored temporal representations into immutable date and time
objects.

A Symfony denormalizer may delegate to the parser and translate failures into the appropriate Serializer exception.

Extraction may use native PHP formatting or Symfony DateTimeNormalizer with matching format configuration.

Previous laboratory experiments verified SQL timestamps, date-only values, ISO 8601 offsets, microseconds, and SQLite
TEXT round trips.

These experiments do not establish compatibility with every DBAL date type or serialization configuration.

## Known limitations

- Compatibility with every native PHP date format is not guaranteed.
- The 48-hour transition search radius is a conservative implementation choice, not a proven upper bound for every
  possible historical or future timezone transition.
- Timezone behavior depends on the timezone database available to PHP.
- Additional component validation compares calendar and time components through whole seconds. Microseconds are
  preserved and checked by round-trip validation when included in the format.
- Performance characteristics of the production parser have not yet been benchmarked.

## Static analysis compatibility

PHPStan 2.4.0 contains an internal function-map signature for `DateTimeZone::getTransitions()` that omits its possible
`false` return value.

Native PHP returns `false` for fixed-offset and abbreviation-based timezone objects.

A local PHPStan stub restores the correct return type without modifying vendor files or disabling static analysis rules.

The workaround is development-only and must be removed when the upstream signature is corrected.

## References

- [DateTimeImmutable::createFromFormat](https://www.php.net/manual/en/datetimeimmutable.createfromformat.php)
- [DateTimeImmutable::getLastErrors](https://www.php.net/manual/en/datetimeimmutable.getlasterrors.php)
- [DateTimeInterface::format](https://www.php.net/manual/en/datetime.format.php)
- [DateTimeZone::getTransitions](https://www.php.net/manual/en/datetimezone.gettransitions.php)
- [date_parse_from_format](https://www.php.net/manual/en/function.date-parse-from-format.php)
- [PHPStan stub files](https://phpstan.org/user-guide/stub-files)
