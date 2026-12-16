# Parse dates and times strictly

Use `NomadRelay\DateTime\StrictDateTimeParser` when the input must match
an exact PHP format. The parser returns a `DateTimeImmutable` or throws
`NomadRelay\Exception\DateTime\InvalidDateTimeException`. It works
independently of the container and HTTP pipeline.

```php
use NomadRelay\DateTime\StrictDateTimeParser;
use NomadRelay\Exception\DateTime\InvalidDateTimeException;

$parser = new StrictDateTimeParser();
$zone = new DateTimeZone('America/Toronto');

try {
    $date = $parser->parse('2026-12-15 09:30:00', 'Y-m-d H:i:s', $zone);
    echo $date->format('Y-m-d H:i:s P');
} catch (InvalidDateTimeException $exception) {
    // Translate the failure at the application boundary.
}
```

Use the exception class for error handling. Diagnostic messages can change.

## Select the representation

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

The timezone argument supplies a fallback. An explicit offset or zone in
the value can take precedence. Unix timestamps represent absolute instants.
Convert to UTC explicitly if your application requires that convention.

## What gets rejected

| Input | Format or context | Reason |
| --- | --- | --- |
| `2026-02-30` | `Y-m-d` | Invalid calendar day |
| `2026-2-3` | `Y-m-d` | Formatting the result would change the input |
| `2026-03-08 02:30:00` | Toronto local time | Spring transition skips the time |
| `2026-11-01 01:30:00` | Toronto local time | Fall transition repeats the time |

The format must contain a temporal directive. Empty formats, null bytes,
unescaped parsing modifiers and native parsing warnings or errors are
rejected. The parser controls initialization and compares the formatted
result with the original byte string.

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

## Missing components and transitions

In UTC, parsing `2026-12-15` with `Y-m-d` produces midnight. Parsing
`09:30:45` with `H:i:s` produces `1970-01-01 09:30:45`. These defaults do
not depend on the system clock.

For a repeated local time, include an explicit offset to select the instant.

```php
$first = $parser->parse('2026-11-01T01:30:00-04:00', 'Y-m-d\TH:i:sP', $zone);
$second = $parser->parse('2026-11-01T01:30:00-05:00', 'Y-m-d\TH:i:sP', $zone);

echo $second->getTimestamp() - $first->getTimestamp();
// 3600
```

Partial formats can hide normalization. For example, midnight on
`2018-11-04` in `America/Sao_Paulo` was skipped. A date-only round trip
could hide an adjustment to 01:00. The parser inspects nearby transitions
and checks local components when needed.

## Limits and maintenance

The implementation uses actual offset changes and a 48-hour search radius.
Timezone data comes from PHP. The radius is a practical bound and the
tested formats cover a subset of PHP's format language. Component checks
compare whole seconds. The round trip checks microseconds when present.

Fixed-offset and abbreviation-based timezone objects can return `false`
from `DateTimeZone::getTransitions()`. The [PHPStan stub](../../stubs/phpstan/DateTimeZone.stub)
records that case for static analysis. See [testing](../testing.md) before
removing it.

## References

- [DateTimeImmutable::createFromFormat](https://www.php.net/manual/en/datetimeimmutable.createfromformat.php)
- [DateTimeImmutable::getLastErrors](https://www.php.net/manual/en/datetimeimmutable.getlasterrors.php)
- [DateTimeInterface::format](https://www.php.net/manual/en/datetime.format.php)
- [DateTimeZone::getTransitions](https://www.php.net/manual/en/datetimezone.gettransitions.php)
- [date_parse_from_format](https://www.php.net/manual/en/function.date-parse-from-format.php)
- [PHPStan stub files](https://phpstan.org/user-guide/stub-files)
