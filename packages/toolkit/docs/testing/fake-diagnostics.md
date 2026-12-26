# Test with fake diagnostics

Use `FakeDiagnostic` to exercise application behavior without starting a
real service. It implements the Core `DiagnosticInterface` and works without
PHPUnit. Each instance has its own inspection counter.

After running `composer install:toolkit` at the monorepo root, save this
example as `packages/toolkit/check-fake.php` and run `php packages/toolkit/check-fake.php`.

```php
<?php

declare(strict_types=1);

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;

require __DIR__ . '/vendor/autoload.php';

$runner = new DiagnosticRunner();
$warning = DiagnosticResult::warning('weather.cache.expired', 'Weather cache has expired.');
$cache = FakeDiagnostic::withResults($warning, $warning);
$silent = FakeDiagnostic::empty();

$report = $runner->run([$cache, $silent]);

if ($report->results !== [$warning, $warning] || $cache->inspectionCount() !== 1) {
    throw new RuntimeException('Expected two results from one cache inspection.');
}

$failure = new RuntimeException('Service unavailable.');
$failing = FakeDiagnostic::failing($failure);
$caught = null;

try {
    $runner->run([$failing, $silent]);
} catch (Throwable $exception) {
    $caught = $exception;
}

if ($caught !== $failure || $failing->inspectionCount() !== 1 || $silent->inspectionCount() !== 1) {
    throw new RuntimeException('Unexpected failure or inspection count.');
}

echo "Checks passed.", PHP_EOL;
```

The script prints `Checks passed.`. The silent diagnostic ran once during
the first execution. The second execution stopped before reaching it.

- `withResults(...$results)` returns the same result instances on every inspection.
- `empty()` emits no results, including no implicit success.
- `failing($throwable)` throws the supplied instance when `inspect()` is called.
- `inspectionCount()` starts at zero and counts every attempt, including failures.

Create a fresh fake when a test needs a fresh counter.

[Run application diagnostics](../architecture/diagnostics.md) · [Testing overview](README.md)
