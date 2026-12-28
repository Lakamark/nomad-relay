<?php

declare(strict_types=1);

use NomadRelay\Configuration\EnvironmentKeys;

// Inspect the inherited scope before declaring local variables.
$inheritedVariables = get_defined_vars();

$visibleVariables = [];

if (isset($this)) {
    $visibleVariables[] = 'LOADER_INSTANCE_VISIBLE';
}

if ($inheritedVariables !== []) {
    $visibleVariables[] = 'LOADER_VARIABLES_VISIBLE';
}

return new EnvironmentKeys(
    optional: $visibleVariables,
);
