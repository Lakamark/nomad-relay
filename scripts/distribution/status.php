<?php

declare(strict_types=1);

use NomadRelay\Monorepo\Distribution\DistributionStatusCommand;
use NomadRelay\Monorepo\Distribution\GitRepository;

$root = dirname(__DIR__, 2);

require $root . '/vendor/autoload.php';

$packages = require __DIR__ . '/config/packages.php';

$command = DistributionStatusCommand::forRepository(
    repository: new GitRepository($root),
    packages: $packages,
    stdout: static function (string $message): void {
        fwrite(STDOUT, $message);
    },
    stderr: static function (string $message): void {
        fwrite(STDERR, $message);
    },
);

exit($command->run(array_slice($argv, 1)));
