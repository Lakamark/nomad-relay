<?php

declare(strict_types=1);

namespace NomadRelay\Container;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

use function DI\autowire;
use function DI\get;

/**
 * Provides the default dependency injection definitions for NomadRelay Core.
 *
 * Centralizes service bindings that require explicit configuration
 * beyond the default PHP-DI autowiring behavior.
 *
 * Applications may replace individual definitions through ContainerFactory.
 *
 * @internal
 */
final readonly class CoreServiceDefinitions
{
    /**
     * Returns the service definitions required by the Core infrastructure.
     *
     * PSR-17 factory interfaces share a single implementation by default.
     * Logging is disabled by default through the PSR-3 NullLogger.
     *
     * @return array<string, mixed>
     */
    public function definitions(): array
    {
        return [
            ResponseFactoryInterface::class => get(Psr17Factory::class),
            ServerRequestFactoryInterface::class => get(Psr17Factory::class),
            StreamFactoryInterface::class => get(Psr17Factory::class),
            UploadedFileFactoryInterface::class => get(Psr17Factory::class),

            LoggerInterface::class => get(NullLogger::class),

            // PHP-DI skips optional constructor parameters during autowiring.
            ApplicationFactory::class => autowire()
                ->constructorParameter('logger', get(LoggerInterface::class))
                ->constructorParameter(
                    'controllerRoutes',
                    get(ControllerRouteProvider::class),
                ),
        ];
    }
}
