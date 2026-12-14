<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Console;

use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Exception\Console\DuplicateCommandNameException;
use NomadRelay\Exception\Console\InvalidCommandDefinitionException;
use NomadRelay\Tests\Fixtures\Console\Command\AliasedCommand;
use NomadRelay\Tests\Fixtures\Console\Command\HelloCommand;
use NomadRelay\Tests\Support\TestBase;
use stdClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;

/**
 * Tests the assembly and initial validation of console applications.
 */
final class ConsoleFactoryTest extends TestBase
{
    public function testCreatesConsoleApplication(): void
    {
        $factory = new ConsoleFactory();

        $application = $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
        );

        $this->assertSame(
            'NomadRelay',
            $application->getName(),
        );

        $this->assertSame(
            '0.1.0',
            $application->getVersion(),
        );
    }

    public function testRejectsDuplicateCommandNames(): void
    {
        $factory = new ConsoleFactory();

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:hello" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [
                new HelloCommand(),
                new HelloCommand(),
            ],
        );
    }

    public function testRejectsAliasConflictingWithExistingCommandName(): void
    {
        $factory = new ConsoleFactory();

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:hello" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [
                new HelloCommand(),
                new AliasedCommand(),
            ],
        );
    }

    public function testRejectsCommandNameConflictingWithExistingAlias(): void
    {
        $factory = new ConsoleFactory();

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:hello" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [
                new AliasedCommand(),
                new HelloCommand(),
            ],
        );
    }

    public function testRejectsDuplicateCommandAliases(): void
    {
        $factory = new ConsoleFactory();

        $firstCommand = new HelloCommand();
        $firstCommand->setAliases(['test:shared']);

        $secondCommand = new AliasedCommand();
        $secondCommand->setAliases(['test:shared']);

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:shared" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [
                $firstCommand,
                $secondCommand,
            ],
        );
    }

    public function testRejectsAliasIdenticalToCommandName(): void
    {
        $factory = new ConsoleFactory();

        $command = new HelloCommand();
        $command->setAliases(['test:hello']);

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:hello" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );
    }

    public function testRejectsRepeatedAliasesWithinCommand(): void
    {
        $factory = new ConsoleFactory();

        $command = new HelloCommand();

        $command->setAliases([
            'test:shared',
            'test:shared',
        ]);

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:shared" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );
    }

    public function testRejectsCommandConflictingWithNativeCommand(): void
    {
        $factory = new ConsoleFactory();

        $command = new HelloCommand();
        $command->setName('list');

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "list" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );
    }

    public function testRejectsAliasConflictingWithNativeCommand(): void
    {
        $factory = new ConsoleFactory();

        $command = new HelloCommand();
        $command->setAliases(['help']);

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "help" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );
    }

    public function testRejectsInvalidCommandType(): void
    {
        $factory = new ConsoleFactory();

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Command at index 0 must be an instance of Command.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [
                new stdClass(),
            ],
        );
    }

    public function testRejectsAssociativeCommandCollection(): void
    {
        $factory = new ConsoleFactory();

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Commands must be provided as a list.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [
                'hello' => new HelloCommand(),
            ],
        );
    }

    public function testRejectsCommandWithoutName(): void
    {
        $factory = new ConsoleFactory();

        $command = new Command();

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Command at index 0 must have a name.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );
    }

    public function testRejectsInvalidAliasType(): void
    {
        $factory = new ConsoleFactory();

        $command = $this->createStub(Command::class);

        $command->method('getName')
            ->willReturn('test:invalid');

        $command->method('getAliases')
            ->willReturn([123]);

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Command names and aliases must be strings.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );
    }

    public function testRejectsEmptyCommandName(): void
    {
        $factory = new ConsoleFactory();

        $command = $this->createStub(Command::class);

        $command->method('getName')
            ->willReturn('');

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Command at index 0 must have a name.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );
    }

    public function testDoesNotResolveLazyCommandsDuringAssembly(): void
    {
        $factory = new ConsoleFactory();

        $loader = $this->createMock(
            CommandLoaderInterface::class,
        );

        $loader->expects($this->never())
            ->method('get');

        $loader->method('getNames')
            ->willReturn(['test:hello']);

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );
    }

    public function testRejectsLoaderNameConflictingWithNativeCommand(): void
    {
        $factory = new ConsoleFactory();

        $loader = $this->createMock(
            CommandLoaderInterface::class,
        );

        $loader->expects($this->never())
            ->method('get');

        $loader->method('getNames')
            ->willReturn(['list']);

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "list" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );
    }

    public function testRejectsLoaderNameConflictingWithCustomCommand(): void
    {
        $factory = new ConsoleFactory();

        $loader = $this->createMock(
            CommandLoaderInterface::class,
        );

        $loader->expects($this->never())
            ->method('get');

        $loader->method('getNames')
            ->willReturn(['test:hello']);

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:hello" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [new HelloCommand()],
            commandLoader: $loader,
        );
    }

    public function testRejectsLoaderNameConflictingWithExistingAlias(): void
    {
        $factory = new ConsoleFactory();

        $loader = $this->createMock(
            CommandLoaderInterface::class,
        );

        $loader->expects($this->never())
            ->method('get');

        $loader->method('getNames')
            ->willReturn(['test:hello']);

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:hello" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [new AliasedCommand()],
            commandLoader: $loader,
        );
    }

    public function testRejectsDuplicateNamesWithinCommandLoader(): void
    {
        $factory = new ConsoleFactory();

        $loader = $this->createMock(
            CommandLoaderInterface::class,
        );

        $loader->expects($this->never())
            ->method('get');

        $loader->method('getNames')
            ->willReturn([
                'test:hello',
                'test:hello',
            ]);

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:hello" is already registered.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );
    }

    public function testRejectsInvalidCommandLoaderNameType(): void
    {
        $factory = new ConsoleFactory();

        $loader = $this->createMock(
            CommandLoaderInterface::class,
        );

        $loader->expects($this->never())
            ->method('get');

        $loader->method('getNames')
            ->willReturn([123]);

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Command loader names must be strings.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );
    }

    public function testRejectsEmptyCommandLoaderName(): void
    {
        $factory = new ConsoleFactory();

        $loader = $this->createMock(
            CommandLoaderInterface::class,
        );

        $loader->expects($this->never())
            ->method('get');

        $loader->method('getNames')
            ->willReturn(['']);

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Command loader names must not be empty.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );
    }

    public function testRejectsEmptyCommandAlias(): void
    {
        $factory = new ConsoleFactory();

        $command = $this->createStub(Command::class);

        $command->method('getName')
            ->willReturn('test:hello');

        $command->method('getAliases')
            ->willReturn(['']);

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Command aliases must not be empty.',
        );

        $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );
    }
}
