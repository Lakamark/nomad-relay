<?php

declare(strict_types=1);

namespace NomadRelay\Modules;

use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use NomadRelay\Modules\Validator\DefinitionValidator;
use ReflectionException;

/**
 * Represents an immutable definition of a module.
 *
 * Provides the metadata required to identify and register
 * a module before its implementation is instantiated.
 */
final readonly class ModuleDefinition
{
    /**
     * Creates and validates a module definition.
     *
     * @param string $id Module identifier in `vendor.module` format.
     * @param string $moduleClass Fully qualified name of the module class.
     * @param ModuleOrigin $origin Origin of the module.
     *
     * @throws InvalidModuleDefinitionException If the identifier or class is invalid.
     * @throws ReflectionException If the module class cannot be reflected.
     */
    public function __construct(
        public string $id,
        public string $moduleClass,
        public ModuleOrigin $origin,
    ) {
        DefinitionValidator::validate($id, $moduleClass);
    }
}
