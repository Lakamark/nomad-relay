<?php

declare(strict_types=1);

use NomadRelay\Configuration\EnvironmentKeys;

return new EnvironmentKeys(
    optional: [
        'OPENAI_API_KEY',
    ],
);
