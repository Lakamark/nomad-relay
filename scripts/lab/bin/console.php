<?php

declare(strict_types=1);

use App\Command\GreetingCommand;
use NomadRelay\Console\ConsoleFactory;

$container = require dirname(__DIR__) . '/bootstrap/container.php';

$console = $container->get(ConsoleFactory::class)->create(
    name: 'NomadeHome',
    version: '0.1.0',
    commands: [
        $container->get(GreetingCommand::class),
    ],
);

$console->setAutoExit(false);

$exitCode = $console->run();

printf("Exit code: %d\n", $exitCode);

printf(
    "Peak memory: %.2f MiB\n",
    memory_get_peak_usage(true) / 1024 / 1024,
);

exit($exitCode);