<?php

declare(strict_types=1);

use App\Logging\ApplicationLogger;
use App\Services\GreetingService;
use NomadRelay\Container\ContainerFactory;
use Psr\Log\LoggerInterface;

use function DI\autowire;
use function DI\get;

require_once dirname(__DIR__) . '/vendor/autoload.php';

return new ContainerFactory()->create([
    LoggerInterface::class => get(ApplicationLogger::class),

    GreetingService::class => autowire()
        ->constructorParameter('applicationName', 'NomadeHome'),
]);