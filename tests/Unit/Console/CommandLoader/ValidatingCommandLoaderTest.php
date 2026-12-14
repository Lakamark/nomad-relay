<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Console\CommandLoader;

use NomadRelay\Console\CommandLoader\ValidatingCommandLoader;
use NomadRelay\Exception\Console\DuplicateCommandNameException;
use NomadRelay\Exception\Console\InvalidCommandDefinitionException;
use NomadRelay\Tests\Fixtures\Console\Command\AliasedCommand;
use NomadRelay\Tests\Fixtures\Console\Command\HelloCommand;
use NomadRelay\Tests\Support\TestBase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\FactoryCommandLoader;

/**
 * Tests validation of commands resolved by the decorated loader.
 */
final class ValidatingCommandLoaderTest extends TestBase
{
    public function testRejectsResolvedCommandWithUndeclaredName(): void
    {
        $loader = new FactoryCommandLoader([
            'test:other' => static fn (): Command =>
            new HelloCommand(),
        ]);

        $validatingLoader = new ValidatingCommandLoader(
            loader: $loader,
            declaredNames: ['test:other'],
        );

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Command loader returned a command that does not match "test:other".',
        );

        $validatingLoader->get('test:other');
    }

    public function testRejectsResolvedCommandWithUndeclaredAlias(): void
    {
        $command = new HelloCommand();
        $command->setAliases(['list']);

        $loader = new FactoryCommandLoader([
            'test:hello' => static fn (): Command => $command,
        ]);

        $validatingLoader = new ValidatingCommandLoader(
            loader: $loader,
            declaredNames: ['test:hello'],
        );

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Command loader returned an undeclared name or alias "list".',
        );

        $validatingLoader->get('test:hello');
    }

    public function testRejectsDuplicateAliasesWithinResolvedCommand(): void
    {
        $command = new HelloCommand();

        $command->setAliases([
            'test:shared',
            'test:shared',
        ]);

        $loader = new FactoryCommandLoader([
            'test:hello' => static fn (): Command => $command,
            'test:shared' => static fn (): Command => $command,
        ]);

        $validatingLoader = new ValidatingCommandLoader(
            loader: $loader,
            declaredNames: ['test:hello', 'test:shared'],
        );

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:shared" is already registered.',
        );

        $validatingLoader->get('test:hello');
    }

    public function testRejectsResolvedAliasIdenticalToCommandName(): void
    {
        $command = new HelloCommand();
        $command->setAliases(['test:hello']);

        $loader = new FactoryCommandLoader([
            'test:hello' => static fn (): Command => $command,
        ]);

        $validatingLoader = new ValidatingCommandLoader(
            loader: $loader,
            declaredNames: ['test:hello'],
        );

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:hello" is already registered.',
        );

        $validatingLoader->get('test:hello');
    }

    public function testRejectsAliasCollisionBetweenResolvedCommands(): void
    {
        $firstCommand = new HelloCommand();
        $firstCommand->setAliases(['test:shared']);

        $secondCommand = new AliasedCommand();
        $secondCommand->setAliases(['test:shared']);

        $loader = new FactoryCommandLoader([
            'test:hello' => static fn (): Command => $firstCommand,
            'test:aliased' => static fn (): Command => $secondCommand,
            'test:shared' => static fn (): Command => $firstCommand,
        ]);

        $validatingLoader = new ValidatingCommandLoader(
            loader: $loader,
            declaredNames: ['test:hello', 'test:aliased', 'test:shared'],
        );

        $this->assertSame(
            $firstCommand,
            $validatingLoader->get('test:hello'),
        );

        $this->expectException(
            DuplicateCommandNameException::class,
        );

        $this->expectExceptionMessageIs(
            'Command name "test:shared" is already registered.',
        );

        $validatingLoader->get('test:aliased');
    }

    public function testRejectsResolvedCommandWithoutPrimaryName(): void
    {
        $command = $this->createStub(Command::class);

        $command->method('getName')
            ->willReturn(null);

        $command->method('getAliases')
            ->willReturn(['test:hello']);

        $loader = new FactoryCommandLoader([
            'test:hello' => static fn (): Command => $command,
        ]);

        $validatingLoader = new ValidatingCommandLoader(
            loader: $loader,
            declaredNames: ['test:hello'],
        );

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Resolved command must have a name.',
        );

        $validatingLoader->get('test:hello');
    }

    public function testRejectsResolvedCommandWithEmptyPrimaryName(): void
    {
        $command = $this->createStub(Command::class);

        $command->method('getName')
            ->willReturn('');

        $command->method('getAliases')
            ->willReturn(['test:hello']);

        $loader = new FactoryCommandLoader([
            'test:hello' => static fn (): Command => $command,
        ]);

        $validatingLoader = new ValidatingCommandLoader(
            loader: $loader,
            declaredNames: ['test:hello'],
        );

        $this->expectException(
            InvalidCommandDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Resolved command must have a name.',
        );

        $validatingLoader->get('test:hello');
    }
}
