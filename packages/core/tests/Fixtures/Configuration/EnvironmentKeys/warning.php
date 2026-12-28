<?php

declare(strict_types=1);

use NomadRelay\Configuration\EnvironmentKeys;

// Intentionally trigger an E_WARNING during configuration execution.
fopen(__DIR__ . '/missing-warning-target.txt', 'rb');

return new EnvironmentKeys();
