<?php

declare(strict_types=1);

/**
 * Exposes a dedicated test environment variable to verify
 * isolated Skeleton process execution.
 */

$value = getenv('NOMADRELAY_TEST_VALUE');

echo $value === false ? 'undefined' : $value;
