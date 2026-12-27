<?php

declare(strict_types=1);

use App\Modules\BuiltIn\StatusModule;
use NomadRelay\Modules\ModuleOrigin;

// Entries are registered in declaration order. Disabled modules remain visible in module:list.
return [
    'nomadrelay.status' => [
        'class' => StatusModule::class,
        'origin' => ModuleOrigin::BuiltIn,
        'enabled' => true,
    ],
];
