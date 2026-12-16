<?php

declare(strict_types=1);

namespace NomadRelay\Modules;

use NomadRelay\Exception\Module\BuiltInModuleRemovalException;
use NomadRelay\Exception\Module\DuplicateModuleIdentifierException;
use NomadRelay\Exception\Module\ModuleNotRegisteredException;

/**
 * Manages registered module definitions and their activation state.
 *
 * Stores module definitions by their unique identifiers
 * without instantiating their implementation classes.
 */
final class ModuleRegistry
{
    /**
     * Registered module definitions indexed by their identifiers.
     *
     * @var array<string, ModuleDefinition>
     */
    private array $definitions = [];

    /**
     * Stores the identifiers of enabled modules.
     *
     * @var array<string, true>
     */
    private array $enabled = [];

    /**
     * Creates a registry from module definitions and enabled identifiers.
     *
     * All definitions are registered before any module is enabled.
     * The original registration order is preserved.
     *
     * @param list<ModuleDefinition> $definitions Module definitions in registration order.
     * @param list<string> $enabledModuleIds Identifiers of modules to enable.
     *
     * @throws DuplicateModuleIdentifierException If an identifier is already registered.
     * @throws ModuleNotRegisteredException If an enabled identifier is unknown.
     */
    public static function fromDefinitions(
        array $definitions,
        array $enabledModuleIds,
    ): self {
        $registry = new self();

        foreach ($definitions as $definition) {
            $registry->register($definition);
        }

        foreach ($enabledModuleIds as $id) {
            $registry->enable($id);
        }

        return $registry;
    }

    /**
     * Returns all registered module definitions in registration order.
     *
     * The returned list includes both enabled and disabled modules.
     *
     * @return list<ModuleDefinition>
     */
    public function definitions(): array
    {
        return array_values($this->definitions);
    }

    /**
     * Registers a module definition without replacing an existing one.
     *
     * Newly registered modules are disabled by default.
     *
     * @param ModuleDefinition $definition The module definition to register.
     *
     * @throws DuplicateModuleIdentifierException If the identifier
     *         is already registered.
     */
    public function register(ModuleDefinition $definition): void
    {
        if (isset($this->definitions[$definition->id])) {
            throw new DuplicateModuleIdentifierException(sprintf(
                'Module identifier "%s" is already registered.',
                $definition->id,
            ));
        }

        $this->definitions[$definition->id] = $definition;
    }

    /**
     * Removes a registered community module and its activation state.
     *
     * Built-in modules cannot be removed from the registry.
     * Unknown module identifiers are silently ignored.
     *
     * @param string $id The module identifier.
     *
     * @throws BuiltInModuleRemovalException If the module is built-in.
     */
    public function unregister(string $id): void
    {
        $definition = $this->find($id);

        if ($definition?->origin === ModuleOrigin::BuiltIn) {
            throw new BuiltInModuleRemovalException(sprintf(
                'Built-in module "%s" cannot be removed.',
                $id,
            ));
        }

        unset($this->definitions[$id], $this->enabled[$id]);
    }

    /**
     * Finds a registered module definition by its identifier.
     *
     * @param string $id The module identifier.
     *
     * @return ModuleDefinition|null The registered definition,
     *                               or null if the identifier is unknown.
     */
    public function find(string $id): ?ModuleDefinition
    {
        return $this->definitions[$id] ?? null;
    }

    /**
     * Determines whether a module is enabled.
     *
     * Returns false for disabled modules and unknown identifiers.
     *
     * @param string $id The module identifier.
     */
    public function isEnabled(string $id): bool
    {
        return isset($this->enabled[$id]);
    }

    /**
     * Enables a registered module.
     *
     * Changes the activation state without modifying
     * the original module definition.
     *
     * @param string $id The module identifier.
     *
     * @throws ModuleNotRegisteredException If the module is not registered.
     */
    public function enable(string $id): void
    {
        if ($this->find($id) === null) {
            throw new ModuleNotRegisteredException(sprintf(
                'Module "%s" is not registered.',
                $id,
            ));
        }

        $this->enabled[$id] = true;
    }

    /**
     * Returns enabled module definitions in registration order.
     *
     * The order in which modules are enabled does not affect
     * the order of the returned definitions.
     *
     * @return list<ModuleDefinition>
     */
    public function enabledDefinitions(): array
    {
        $definitions = [];

        foreach ($this->definitions as $id => $definition) {
            if ($this->isEnabled($id)) {
                $definitions[] = $definition;
            }
        }

        return $definitions;
    }

    /**
     * Disables a module without removing its registered definition.
     *
     * Already disabled modules and unknown identifiers are ignored.
     *
     * @param string $id The module identifier.
     */
    public function disable(string $id): void
    {
        unset($this->enabled[$id]);
    }
}
