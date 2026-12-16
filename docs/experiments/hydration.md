# Hydration and persistence experiments

Archived experiment · [lab/hydration-poc](https://github.com/Lakamark/nomad-relay-core/tree/c028c1ba471d366731572daceb50b4abcf2d0541)

These measurements describe the archived code and workload. For current
guidance, see [application-owned persistence](../architecture/persistence.md).

The experimental-hydrator branch explored Symfony Serializer 8.2.1, Doctrine DBAL 4.6 and PHP 8.4/8.5 on Linux. The final run passed 44 tests and 76 assertions on both versions, with PHPStan at maximum level.

## Findings

- Constructor hydration supports readonly rows, enums, name conversion and dates.
- Unknown fields are ignored by default; strict mode requires metadata configuration.
- Missing required constructor arguments and incompatible values are rejected in the tested cases.
- Native date parsing can silently normalize invalid dates. See [strict parsing](../architecture/datetime.md).
- SQLite generated identifiers can be read after insertion and used to construct immutable rows.
- ArrayDenormalizer works at runtime but its collection return type required explicit checks for PHPStan. Individual hydration preserved generic type inference.

## Hydration benchmark

Median of three isolated processes, 100,000 simple two-property objects. Input preparation and SQL excluded; serializer metadata warmed up.

| Strategy | PHP 8.4 (ms) | PHP 8.5 (ms) | Additional PHP peak bytes |
| --- | ---: | ---: | ---: |
| Direct PHP | 13.070 | 19.900 | 11142088 |
| Individual Symfony | 709.388 | 1172.617 | 11145992 |
| Symfony collection with type checks | 743.902 | 1217.235 | 13247512 |

Run: https://github.com/Lakamark/nomad-relay-core/actions/runs/49451307355

## DBAL benchmark

SQLite in memory, 100,000 rows, median of three isolated processes. SQL execution and consumption included; database preparation excluded. No output collection retained.

| Strategy | PHP 8.4 (ms) | PHP 8.5 (ms) | PHP 8.5 additional peak bytes |
| --- | ---: | ---: | ---: |
| Fetch all, raw | 55.353 | 54.356 | 44518064 |
| Iterate, raw | 52.788 | 54.350 | 73872 |
| Fetch all, native | 67.208 | 69.685 | 44518224 |
| Iterate, native | 68.376 | 68.860 | 73872 |
| Fetch all, Symfony | 1507.257 | 1534.952 | 44522992 |
| Iterate, Symfony | 1630.225 | 1783.947 | 73872 |

Run: https://github.com/Lakamark/nomad-relay-core/actions/runs/49452188553

Progressive consumption reduced incremental PHP peak memory by approximately 99.83% in this workload. Native construction was substantially faster than generic hydration.

## Limitations

These are simple rows, warmed metadata, CI runners and an in-memory SQLite database. PHP memory measurements exclude some native allocations and database preparation. Other drivers may buffer results. Do not infer Raspberry Pi performance or PHP version superiority. The full Core suite was not part of these experimental runs.


[Related persistence experiment](persistence.md) · [Documentation index](../README.md)
