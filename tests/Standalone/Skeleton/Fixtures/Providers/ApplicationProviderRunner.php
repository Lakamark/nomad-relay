<?php

/**
 * Execute the shared Skeleton bootstrap with an isolated
 * application provider and report its registration calls.
 */

declare(strict_types=1);

use App\Providers\ApplicationServiceProvider;
use NomadRelay\Monorepo\Tests\Standalone\Skeleton\Fixtures\Providers\ProbeApplicationProvider;

require dirname(__DIR__, 2) . '/bootstrap.php';

$directory = $argv[1];

// Substitute the application provider before Composer loads
// its distributed implementation in this isolated process.
if (!class_alias(
    ProbeApplicationProvider::class,
    ApplicationServiceProvider::class,
)) {
    throw new RuntimeException(
        'Unable to substitute the Skeleton application provider.'
    );
}

require $directory . '/bootstrap/app.php';

echo json_encode(
    ProbeApplicationProvider::$calls,
    JSON_THROW_ON_ERROR,
);
