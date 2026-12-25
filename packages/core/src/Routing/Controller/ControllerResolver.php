<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Controller;

use NomadRelay\Exception\Routing\InvalidControllerException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * Resolves controller instances through a PSR-11 container.
 *
 * Preserves the supplied controller order and delegates
 * dependency resolution to the application container.
 */
final readonly class ControllerResolver
{
    public function __construct(
        private ContainerInterface $container,
    ) {
    }

    /**
     * Resolves the supplied controller classes.
     *
     * @param list<class-string> $controllerClasses Controller classes to resolve.
     *
     * @return list<object> Resolved controller instances.
     *
     * @throws ContainerExceptionInterface If controller resolution fails.
     * @throws InvalidControllerException If a resolved service does not
     *                                   match the requested controller class.
     */
    public function resolve(array $controllerClasses): array
    {
        $controllers = [];

        foreach ($controllerClasses as $className) {
            $controller = $this->container->get($className);

            if (!$controller instanceof $className) {
                throw new InvalidControllerException(sprintf(
                    'Controller "%s" expected. Received %s.',
                    $className,
                    get_debug_type($controller),
                ));
            }

            $controllers[] = $controller;
        }

        return $controllers;
    }
}
