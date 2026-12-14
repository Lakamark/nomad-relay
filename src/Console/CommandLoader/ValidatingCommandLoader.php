<?php

declare(strict_types=1);

namespace NomadRelay\Console\CommandLoader;

use NomadRelay\Exception\Console\DuplicateCommandNameException;
use NomadRelay\Exception\Console\InvalidCommandDefinitionException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;

/**
 * Validates commands resolved by a decorated command loader.
 *
 * Preserves lazy command resolution while ensuring that
 * resolved commands match their requested names and
 * previously validated declarations.
 *
 * @internal
 */
final class ValidatingCommandLoader implements CommandLoaderInterface
{
    /**
     * Tracks the primary command name associated with each
     * previously validated name or alias.
     *
     * @var array<string, string>
     */
    private array $resolvedNames = [];

    /**
     * @param CommandLoaderInterface $loader Decorated command loader.
     * @param list<non-empty-string> $declaredNames Validated command names.
     */
    public function __construct(
        private readonly CommandLoaderInterface $loader,
        private readonly array $declaredNames,
    ) {
    }

    /**
     * Resolves and validates a command before registration.
     *
     * @param string $name Requested command name or alias.
     *
     * @return Command The resolved command.
     *
     * @throws InvalidCommandDefinitionException If the resolved
     *         command has invalid or undeclared names.
     * @throws DuplicateCommandNameException If a name or alias
     *         conflicts with another logical command.
     */
    public function get(string $name): Command
    {
        $command = $this->loader->get($name);

        [$commandName, $names] = $this->resolveCommandNames(
            $command,
            $name,
        );

        $validatedNames = $this->validateResolvedNames(
            $commandName,
            $names,
        );

        $this->reserveCommandNames(
            $commandName,
            $validatedNames,
        );

        return $command;
    }

    /**
     * Checks whether the decorated loader provides a declared command.
     *
     * @param string $name Requested command name.
     *
     * @return bool Whether the command exists.
     */
    public function has(string $name): bool
    {
        return in_array($name, $this->declaredNames, true)
            && $this->loader->has($name);
    }

    /**
     * Returns the previously validated command names.
     *
     * @return list<non-empty-string> Declared command names.
     */
    public function getNames(): array
    {
        return $this->declaredNames;
    }

    /**
     * Resolves the primary name and aliases of a command.
     *
     * Ensures that the command has a primary name and matches
     * the requested name or one of its aliases.
     *
     * @param Command $command Resolved command.
     * @param string $requestedName Requested command name or alias.
     *
     * @return array{non-empty-string, array<array-key, mixed>}
     *         Primary command name and associated names.
     *
     * @throws InvalidCommandDefinitionException If the command
     *         has no primary name or does not match the requested name.
     */
    private function resolveCommandNames(
        Command $command,
        string $requestedName,
    ): array {
        $commandName = $command->getName();
        $aliases = $command->getAliases();

        if ($commandName === null || $commandName === '') {
            throw new InvalidCommandDefinitionException(
                'Resolved command must have a name.',
            );
        }

        if (
            $commandName !== $requestedName
            && !in_array($requestedName, $aliases, true)
        ) {
            throw new InvalidCommandDefinitionException(sprintf(
                'Command loader returned a command that does not match "%s".',
                $requestedName,
            ));
        }

        $names = $aliases;

        array_unshift($names, $commandName);

        return [$commandName, $names];
    }

    /**
     * Validates the names associated with a resolved command.
     *
     * Rejects undeclared names, internal duplicates, and names
     * previously reserved by another logical command.
     *
     * Does not modify the current name reservations.
     *
     * @param string $commandName Primary command name.
     * @param array<array-key, mixed> $names Resolved names and aliases.
     *
     * @return list<non-empty-string> Validated names and aliases.
     *
     * @throws InvalidCommandDefinitionException If a resolved
     *         name or alias was not declared.
     * @throws DuplicateCommandNameException If a resolved
     *         name or alias conflicts with an existing reservation.
     */
    private function validateResolvedNames(
        string $commandName,
        array $names,
    ): array {
        $seenNames = [];
        $validatedNames = [];

        foreach ($names as $resolvedName) {
            if (!in_array($resolvedName, $this->declaredNames, true)) {
                throw new InvalidCommandDefinitionException(sprintf(
                    'Command loader returned an undeclared name or alias "%s".',
                    is_string($resolvedName)
                        ? $resolvedName
                        : get_debug_type($resolvedName),
                ));
            }

            if (
                isset($seenNames[$resolvedName])
                || (
                    isset($this->resolvedNames[$resolvedName])
                    && $this->resolvedNames[$resolvedName] !== $commandName
                )
            ) {
                throw new DuplicateCommandNameException(sprintf(
                    'Command name "%s" is already registered.',
                    $resolvedName,
                ));
            }

            $seenNames[$resolvedName] = true;
            $validatedNames[] = $resolvedName;
        }

        return $validatedNames;
    }

    /**
     * Reserves validated names for a logical command.
     *
     * Updates the internal state only after all associated
     * names have been successfully validated.
     *
     * @param string $commandName Primary command name.
     * @param list<non-empty-string> $names Validated names and aliases.
     */
    private function reserveCommandNames(
        string $commandName,
        array $names,
    ): void {
        foreach ($names as $name) {
            $this->resolvedNames[$name] = $commandName;
        }
    }
}
