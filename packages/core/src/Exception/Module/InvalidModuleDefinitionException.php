<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Module;

use InvalidArgumentException;
use NomadRelay\Contracts\Module\ModuleInterface;

/**
 * Indicates that a module definition or its configuration is invalid.
 *
 * This exception covers malformed configuration entries, invalid
 * module identifiers and incompatible implementation classes.
 */
final class InvalidModuleDefinitionException extends InvalidArgumentException
{
    /**
     * Report a module identifier that is not a string.
     */
    public static function invalidIdentifierType(): self
    {
        return new self(
            'Module identifiers must be strings.'
        );
    }

    /**
     * Report a module configuration that is not an array.
     */
    public static function invalidConfiguration(string $id): self
    {
        return new self(
            "Module $id configuration must be an array."
        );
    }

    /**
     * Report a missing or invalid module class name.
     */
    public static function invalidClassName(string $id): self
    {
        return new self(
            "Module $id requires a class name."
        );
    }

    /**
     * Report a missing or invalid module origin.
     */
    public static function invalidOrigin(string $id): self
    {
        return new self(
            "Module $id requires a valid origin."
        );
    }

    /**
     * Report a missing or non-boolean module activation flag.
     */
    public static function invalidEnabledFlag(string $id): self
    {
        return new self(
            "Module $id requires a boolean enabled flag."
        );
    }

    /**
     * Report a module identifier that does not follow
     * the required vendor.module naming convention.
     */
    public static function invalidIdentifier(string $id): self
    {
        return new self(sprintf(
            'Invalid module identifier "%s". Expected vendor.module.',
            $id,
        ));
    }

    /**
     * Report a module class that cannot be instantiated
     * or does not implement the module contract.
     */
    public static function invalidModuleClass(
        string $moduleClass,
    ): self {
        return new self(sprintf(
            'Module class "%s" must be instantiable and implement %s.',
            $moduleClass,
            ModuleInterface::class,
        ));
    }
}
