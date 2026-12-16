<?php

declare(strict_types=1);

namespace NomadRelay\Modules\Validator;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use ReflectionClass;
use ReflectionException;

/**
 * Validates module definitions before registration.
 *
 * Ensures that module identifiers follow the expected naming
 * convention and that their implementation classes satisfy
 * the module contract without requiring instantiation.
 *
 * @internal
 */
final class DefinitionValidator
{
    /**
     * Validates a module identifier and its implementation class.
     *
     * @param string $id Module identifier in `vendor.module` format.
     * @param string $moduleClass Fully qualified name of the module class.
     *
     * @throws InvalidModuleDefinitionException If the identifier is invalid
     *         or the module class is incompatible or non-instantiable.
     * @throws ReflectionException If the module class cannot be reflected.
     */
    public static function validate(string $id, string $moduleClass): void
    {
        if (preg_match('/\A[a-z][a-z0-9-]*\.[a-z][a-z0-9-]*\z/', $id) !== 1) {
            throw new InvalidModuleDefinitionException(sprintf(
                'Invalid module identifier "%s". Expected vendor.module.',
                $id,
            ));
        }

        if (
            !is_a($moduleClass, ModuleInterface::class, true)
            || !new ReflectionClass($moduleClass)->isInstantiable()
        ) {
            throw new InvalidModuleDefinitionException(sprintf(
                'Module class "%s" must be instantiable and implement %s.',
                $moduleClass,
                ModuleInterface::class,
            ));
        }
    }
}
