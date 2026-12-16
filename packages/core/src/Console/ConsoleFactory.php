<?php

declare(strict_types=1);

namespace NomadRelay\Console;

use NomadRelay\Console\CommandLoader\ValidatingCommandLoader;
use NomadRelay\Exception\Console\DuplicateCommandNameException;
use NomadRelay\Exception\Console\InvalidCommandDefinitionException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;

/**
 * Creates assembled NomadRelay console applications.
 *
 * Provides the public entry point for constructing console
 * applications independently of the HTTP infrastructure.
 */
final readonly class ConsoleFactory
{
    /**
     * Creates a console application with the supplied identity
     * and custom commands.
     *
     * Native Symfony commands remain available.
     *
     * The application is constructed without executing
     * any console command.
     *
     * @param string $name Console application name.
     * @param string $version Console application version.
     * @param array<array-key, mixed> $commands Custom console commands,
     *        provided as a sequentially indexed list of Command instances.
     * @param CommandLoaderInterface|null $commandLoader Optional loader
     *         responsible for resolving console commands on demand.
     *
     * @return Application The assembled console application.
     *
     * @throws InvalidCommandDefinitionException If the collection
     *         is not a list or contains an invalid command, name,
     *         or alias.
     * @throws DuplicateCommandNameException If a command name
     *         or alias is already registered.
     */
    public function create(
        string $name,
        string $version,
        array $commands = [],
        ?CommandLoaderInterface $commandLoader = null,
    ): Application {
        $this->validateCommandCollection($commands);

        $application = new Application(
            name: $name,
            version: $version,
        );

        foreach ($commands as $index => $command) {
            $names = $this->resolveCommandNames(
                $command,
                $index,
            );

            $this->validateCommandNames(
                $application,
                $names,
            );

            $application->addCommand($command);
        }

        if ($commandLoader !== null) {
            $names = $this->validateCommandLoader(
                $application,
                $commandLoader,
            );

            $application->setCommandLoader(
                new ValidatingCommandLoader(
                    loader: $commandLoader,
                    declaredNames: $names,
                ),
            );
        }

        return $application;
    }

    /**
     * Validates the structure and contents of the command collection.
     *
     * Commands must be provided as a sequentially indexed list
     * containing only Symfony Command instances.
     *
     * @param array<array-key, mixed> $commands Command collection.
     *
     * @phpstan-assert list<Command> $commands
     *
     * @throws InvalidCommandDefinitionException If the collection
     *         is not a list or contains an invalid command instance.
     */
    private function validateCommandCollection(
        array $commands,
    ): void {
        if (!array_is_list($commands)) {
            throw new InvalidCommandDefinitionException(
                'Commands must be provided as a list.',
            );
        }

        foreach ($commands as $index => $command) {
            if (!$command instanceof Command) {
                throw new InvalidCommandDefinitionException(sprintf(
                    'Command at index %d must be an instance of Command.',
                    $index,
                ));
            }
        }
    }

    /**
     * Resolves the primary name and aliases of a command.
     *
     * The primary name is returned first, followed by the aliases
     * in their original order.
     *
     * @param Command $command Command being validated.
     * @param int $index Position within the command collection.
     *
     * @return list<non-empty-string> The command name and aliases.
     *
     * @throws InvalidCommandDefinitionException If the command
     *         has no name or contains an invalid or empty alias.
     */
    private function resolveCommandNames(
        Command $command,
        int $index,
    ): array {
        $commandName = $command->getName();

        if ($commandName === null || $commandName === '') {
            throw new InvalidCommandDefinitionException(sprintf(
                'Command at index %d must have a name.',
                $index,
            ));
        }

        $names = [$commandName];

        foreach ($command->getAliases() as $alias) {
            if (!is_string($alias)) {
                throw new InvalidCommandDefinitionException(
                    'Command names and aliases must be strings.',
                );
            }

            if ($alias === '') {
                throw new InvalidCommandDefinitionException(
                    'Command aliases must not be empty.',
                );
            }

            $names[] = $alias;
        }

        return $names;
    }

    /**
     * Validates command names against internal and registered names.
     *
     * Rejects duplicate names within the same command and conflicts
     * with commands or aliases already registered in the application.
     *
     * @param Application $application Console application.
     * @param list<string> $names Command name and aliases.
     *
     * @throws DuplicateCommandNameException If a name or alias
     *         is already registered or repeated.
     */
    private function validateCommandNames(
        Application $application,
        array $names,
    ): void {
        $seenNames = [];

        foreach ($names as $registeredName) {
            if (
                isset($seenNames[$registeredName])
                || $application->has($registeredName)
            ) {
                throw new DuplicateCommandNameException(sprintf(
                    'Command name "%s" is already registered.',
                    $registeredName,
                ));
            }

            $seenNames[$registeredName] = true;
        }
    }

    /**
     * Validates the command names declared by the loader.
     *
     * Rejects invalid names, duplicate names, and conflicts
     * with registered commands and aliases without resolving
     * commands from the supplied loader.
     *
     * @param Application $application Console application.
     * @param CommandLoaderInterface $commandLoader Command loader.
     *
     * @return list<non-empty-string> Validated command names.
     *
     * @throws InvalidCommandDefinitionException If a declared
     *         command name is invalid.
     * @throws DuplicateCommandNameException If a declared command
     *         name is repeated or conflicts with a registered name.
     */
    private function validateCommandLoader(
        Application $application,
        CommandLoaderInterface $commandLoader,
    ): array {
        $names = $this->normalizeCommandLoaderNames(
            $commandLoader->getNames(),
        );

        $this->validateCommandNames(
            $application,
            $names,
        );

        return $names;
    }

    /**
     * Validates and normalizes command loader names.
     *
     * Preserves the original value order while normalizing
     * array keys into a sequentially indexed list.
     *
     * @param array<array-key, mixed> $names Declared command names.
     *
     * @return list<non-empty-string> Validated command names.
     *
     * @throws InvalidCommandDefinitionException If a declared
     *         command name is not a string or is empty.
     */
    private function normalizeCommandLoaderNames(
        array $names,
    ): array {
        $normalizedNames = [];

        foreach ($names as $name) {
            if (!is_string($name)) {
                throw new InvalidCommandDefinitionException(
                    'Command loader names must be strings.',
                );
            }

            if ($name === '') {
                throw new InvalidCommandDefinitionException(
                    'Command loader names must not be empty.',
                );
            }

            $normalizedNames[] = $name;
        }

        return $normalizedNames;
    }
}
