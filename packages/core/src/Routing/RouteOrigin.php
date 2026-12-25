<?php

declare(strict_types=1);

namespace NomadRelay\Routing;

use NomadRelay\Contracts\Module\ModuleInterface;

/**
 * Describes the registration origin of a route.
 *
 * Provides immutable metadata for route inspection
 * and diagnostic tools.
 */
final readonly class RouteOrigin
{
    /**
     * Creates an immutable route origin.
     *
     * @param RouteOriginType $type Route registration source.
     * @param class-string<ModuleInterface>|null $moduleClass Owning module class.
     * @param class-string|null $controllerClass Controller class.
     * @param non-empty-string|null $method PHP handler method name.
     */
    private function __construct(
        public RouteOriginType $type,
        public ?string $moduleClass = null,
        public ?string $controllerClass = null,
        public ?string $method = null,
    ) {
    }

    /**
     * Creates an origin for a route registered directly
     * by the application.
     */
    public static function application(): self
    {
        return new self(
            type: RouteOriginType::Application,
        );
    }

    /**
     * Creates an origin for a route provided directly
     * by a registered module.
     *
     * @param class-string<ModuleInterface> $moduleClass Owning module class.
     */
    public static function module(string $moduleClass): self
    {
        return new self(
            type: RouteOriginType::Module,
            moduleClass: $moduleClass,
        );
    }

    /**
     * Creates an origin for a route declared by a controller
     * discovered within a registered module.
     *
     * @param class-string<ModuleInterface> $moduleClass Owning module class.
     * @param class-string $controllerClass Controller class.
     * @param non-empty-string $method PHP handler method name.
     */
    public static function controller(
        string $moduleClass,
        string $controllerClass,
        string $method,
    ): self {
        return new self(
            type: RouteOriginType::Controller,
            moduleClass: $moduleClass,
            controllerClass: $controllerClass,
            method: $method,
        );
    }
}
