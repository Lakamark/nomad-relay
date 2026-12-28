<?php

declare(strict_types=1);

namespace NomadRelay\Configuration;

use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use SensitiveParameter;

/**
 * Defines the environment variable names recognized by
 * a NomadRelay application.
 *
 * Built-in environment keys are permanently available and
 * cannot be reclassified by application-specific registrations.
 *
 * Applications may register additional required and optional
 * environment variables without modifying the Core.
 *
 * Duplicate registrations within the same category are removed
 * while preserving their first registration order.
 *
 * This immutable collection manages variable names only.
 * Environment loading and value validation are handled separately.
 */
final readonly class EnvironmentKeys
{
    /**
     * Environment variables permanently supported by the Core.
     *
     * These variables have default values provided by
     * ApplicationConfig and do not require explicit registration.
     *
     * @var list<string>
     */
    private const array BUILT_IN_KEYS = [
        'APP_NAME',
        'APP_ENV',
        'APP_DEBUG',
        'APP_TIMEZONE',
        'APP_LOCALE',
    ];

    /**
     * Environment variable names must begin with an uppercase
     * ASCII letter and contain only uppercase ASCII letters,
     * digits and underscores.
     */
    private const string KEY_NAME_PATTERN = '/\A[A-Z][A-Z0-9_]*\z/';

    /**
     * Validated and deduplicated required environment variables.
     *
     * @var list<string>
     */
    private array $required;

    /**
     * Validated and deduplicated optional environment variables.
     *
     * @var list<string>
     */
    private array $optional;

    /**
     * Create an immutable environment key collection.
     *
     * Registration collections must contain sequential,
     * zero-based lists of valid environment variable names.
     *
     * Built-in variables cannot be reclassified.
     * A variable cannot be both required and optional.
     *
     * @param array<array-key, mixed> $required Additional mandatory variables.
     * @param array<array-key, mixed> $optional Additional optional variables.
     *
     * @throws InvalidEnvironmentKeyException If a registration
     *     is invalid or conflicts with another category.
     */
    public function __construct(
        #[SensitiveParameter]
        array $required = [],
        #[SensitiveParameter]
        array $optional = [],
    ) {
        $this->required = $this->validateNames($required, 'required');
        $this->optional = $this->validateNames($optional, 'optional');

        $this->validateCategoryConflicts();
    }

    /**
     * Return the environment variable names supported
     * by the Core.
     *
     * @return list<string>
     */
    public function builtIn(): array
    {
        return self::BUILT_IN_KEYS;
    }

    /**
     * Return the application-specific environment variables
     * registered as required.
     *
     * @return list<string>
     */
    public function required(): array
    {
        return $this->required;
    }

    /**
     * Return the application-specific environment variables
     * registered as optional.
     *
     * @return list<string>
     */
    public function optional(): array
    {
        return $this->optional;
    }

    /**
     * Return all recognized environment variable names.
     *
     * Built-in keys are returned first, followed by required
     * and optional application-specific keys.
     *
     * @return list<string>
     */
    public function all(): array
    {
        return [
            ...self::BUILT_IN_KEYS,
            ...$this->required,
            ...$this->optional,
        ];
    }

    /**
     * Determine whether a variable name belongs to the Core.
     */
    public function isBuiltIn(string $name): bool
    {
        return in_array($name, self::BUILT_IN_KEYS, true);
    }

    /**
     * Determine whether a variable name is explicitly
     * registered as required.
     */
    public function isRequired(string $name): bool
    {
        return in_array($name, $this->required, true);
    }

    /**
     * Determine whether a variable name is explicitly
     * registered as optional.
     */
    public function isOptional(string $name): bool
    {
        return in_array($name, $this->optional, true);
    }

    /**
     * Determine whether a variable name is recognized by
     * the Core or explicitly registered by the application.
     *
     * Variable name comparisons are case-sensitive.
     */
    public function isAllowed(string $name): bool
    {
        return $this->isBuiltIn($name)
            || $this->isRequired($name)
            || $this->isOptional($name);
    }

    /**
     * Validate and deduplicate environment variable registrations.
     *
     * Collection structure is validated before individual
     * entries are inspected.
     *
     * Each entry must be a string matching the environment
     * variable naming convention.
     *
     * Built-in variables cannot be registered again.
     * Duplicate names retain their first registration position.
     *
     * @param array<array-key, mixed> $names Raw variable registrations.
     * @param 'required'|'optional' $category Registration category.
     *
     * @return list<string>
     *
     * @throws InvalidEnvironmentKeyException If the collection
     *     structure or an individual declaration is invalid.
     */
    private function validateNames(
        #[SensitiveParameter]
        array $names,
        string $category,
    ): array {
        if (!array_is_list($names)) {
            throw InvalidEnvironmentKeyException::invalidList($category);
        }

        $validated = [];

        foreach ($names as $index => $name) {
            if (!is_string($name)) {
                throw InvalidEnvironmentKeyException::invalidType(
                    $category,
                    $index
                );
            }

            if (preg_match(self::KEY_NAME_PATTERN, $name) !== 1) {
                throw InvalidEnvironmentKeyException::invalidName(
                    $category,
                    $index
                );
            }

            if ($this->isBuiltIn($name)) {
                throw InvalidEnvironmentKeyException::builtInKeyRegistration(
                    $name,
                    $category
                );
            }

            $validated[$name] = $name;
        }

        return array_values($validated);
    }

    /**
     * Ensure required and optional registrations are mutually
     * exclusive.
     *
     * The first conflict is reported according to the original
     * required environment variable registration order.
     *
     * @throws InvalidEnvironmentKeyException If a variable
     *     belongs to both registration categories.
     */
    private function validateCategoryConflicts(): void
    {
        foreach ($this->required as $name) {
            if ($this->isOptional($name)) {
                throw InvalidEnvironmentKeyException::conflictingRegistration(
                    $name
                );
            }
        }
    }
}
