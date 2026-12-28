<?php

declare(strict_types=1);

use NomadRelay\Configuration\EnvironmentKeys;

return new EnvironmentKeys(
    required: [
        'WEATHER_API_KEY',
    ],
);
