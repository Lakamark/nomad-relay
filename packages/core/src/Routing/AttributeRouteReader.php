<?php

declare(strict_types=1);

namespace NomadRelay\Routing;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Exception\Routing\InvalidRouteHandlerException;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionObject;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Discovers HTTP routes declared through method attributes.
 */
final class AttributeRouteReader
{
    /**
     * Reads route attributes and binds their handlers
     * to the supplied object instance.
     *
     * @return iterable<RouteDefinition>
     *
     * @throws ReflectionException
     * @throws InvalidRouteHandlerException
     */
    public static function read(object $target): iterable
    {
        $reflection = new ReflectionObject($target);

        foreach ($reflection->getMethods() as $method) {
            foreach ($method->getAttributes(Route::class) as $attribute) {
                self::validateHandler($method);

                $route = $attribute->newInstance();

                yield new RouteDefinition(
                    name: $route->name,
                    path: $route->path,
                    methods: $route->methods,
                    handler: $method->getClosure($target),
                );
            }
        }
    }

    /**
     * Validates the visibility and signature of a route handler.
     *
     * @throws InvalidRouteHandlerException
     */
    private static function validateHandler(ReflectionMethod $method): void
    {
        $handler = sprintf(
            '%s::%s',
            $method->getDeclaringClass()->getName(),
            $method->getName(),
        );

        if (!$method->isPublic()) {
            throw new InvalidRouteHandlerException(sprintf(
                'Route handler "%s" must be public.',
                $handler,
            ));
        }

        if ($method->isStatic()) {
            throw new InvalidRouteHandlerException(sprintf(
                'Route handler "%s" must not be static.',
                $handler,
            ));
        }

        if ($method->getNumberOfParameters() !== 1) {
            throw new InvalidRouteHandlerException(sprintf(
                'Route handler "%s" must declare exactly one parameter.',
                $handler,
            ));
        }

        $parameter = $method->getParameters()[0];
        $type = $parameter->getType();

        if (
            !$type instanceof ReflectionNamedType
            || $type->getName() !== Request::class
            || $type->allowsNull()
        ) {
            throw new InvalidRouteHandlerException(sprintf(
                'Route handler "%s" must declare a parameter of type %s.',
                $handler,
                Request::class,
            ));
        }

        if ($parameter->isPassedByReference()) {
            throw new InvalidRouteHandlerException(sprintf(
                'Route handler "%s" must not accept a parameter by reference.',
                $handler,
            ));
        }

        if ($parameter->isVariadic()) {
            throw new InvalidRouteHandlerException(sprintf(
                'Route handler "%s" must not accept a variadic parameter.',
                $handler,
            ));
        }

        $returnType = $method->getReturnType();

        if (
            !$returnType instanceof ReflectionNamedType
            || $returnType->allowsNull()
            || !is_a($returnType->getName(), Response::class, true)
        ) {
            throw new InvalidRouteHandlerException(sprintf(
                'Route handler "%s" must return %s or a subclass.',
                $handler,
                Response::class,
            ));
        }
    }
}
