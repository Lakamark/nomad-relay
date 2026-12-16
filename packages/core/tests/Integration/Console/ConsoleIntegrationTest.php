<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Console;

use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Exception\Console\DuplicateCommandNameException;
use NomadRelay\Tests\Fixtures\Console\Command\AliasedCommand;
use NomadRelay\Tests\Fixtures\Console\Command\HelloCommand;
use NomadRelay\Tests\Support\TestBase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;
use Symfony\Component\Console\CommandLoader\ContainerCommandLoader;
use Symfony\Component\Console\CommandLoader\FactoryCommandLoader;
use Throwable;

/**
 * Tests console application execution and integration with Symfony loaders.
 */
final class ConsoleIntegrationTest extends TestBase
{
    public function testSupportsNativeListCommand(): void
    {
        $factory = new ConsoleFactory();

        $application = $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
        );

        $tester = $this->tools
            ->console()
            ->createApplicationTester($application);

        $statusCode = $tester->run(
            ['command' => 'list'],
            [
                'interactive' => false,
                'decorated' => false,
            ],
        );

        $this->assertSame(
            Command::SUCCESS,
            $statusCode,
        );

        $this->assertStringContainsString(
            'Available commands:',
            $tester->getDisplay(true),
        );
    }

    public function testSupportsCustomCommand(): void
    {
        $factory = new ConsoleFactory();

        $application = $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [
                new HelloCommand(),
            ],
        );

        $tester = $this->tools
            ->console()
            ->createApplicationTester($application);

        $statusCode = $tester->run(
            ['command' => 'test:hello'],
            [
                'interactive' => false,
                'decorated' => false,
            ],
        );

        $this->assertSame(
            Command::SUCCESS,
            $statusCode,
        );

        $this->assertSame(
            "Hello NomadRelay!\n",
            $tester->getDisplay(true),
        );
    }

    public function testSupportsLazyCommandExecution(): void
    {
        $factory = new ConsoleFactory();

        $loader = new FactoryCommandLoader([
            'test:hello' => static fn (): Command =>
            new HelloCommand(),
        ]);

        $application = $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );

        $tester = $this->tools
            ->console()
            ->createApplicationTester($application);

        $statusCode = $tester->run(
            ['command' => 'test:hello'],
            [
                'interactive' => false,
                'decorated' => false,
            ],
        );

        $this->assertSame(
            Command::SUCCESS,
            $statusCode,
        );

        $this->assertSame(
            "Hello NomadRelay!\n",
            $tester->getDisplay(true),
        );
    }

    public function testSupportsLazyCommandExecutionByAlias(): void
    {
        $factory = new ConsoleFactory();

        $command = new AliasedCommand();

        $loader = new FactoryCommandLoader([
            'test:aliased' => static fn (): Command => $command,
            'test:hello' => static fn (): Command => $command,
        ]);

        $application = $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );

        $tester = $this->tools
            ->console()
            ->createApplicationTester($application);

        $statusCode = $tester->run(
            ['command' => 'test:hello'],
            [
                'interactive' => false,
                'decorated' => false,
            ],
        );

        $this->assertSame(
            Command::SUCCESS,
            $statusCode,
        );

        $this->assertSame(
            "Aliased command!\n",
            $tester->getDisplay(true),
        );

        $this->assertSame(
            $command,
            $application->get('test:aliased'),
        );

        $this->assertSame(
            $command,
            $application->get('test:hello'),
        );
    }

    public function testPreservesResolvedCommandsAfterCollision(): void
    {
        $factory = new ConsoleFactory();

        $firstCommand = new HelloCommand();
        $firstCommand->setAliases(['test:shared']);

        $secondCommand = new AliasedCommand();
        $secondCommand->setAliases(['test:shared']);

        $loader = new FactoryCommandLoader([
            'test:hello' => static fn (): Command => $firstCommand,
            'test:aliased' => static fn (): Command => $secondCommand,
            'test:shared' => static fn (): Command => $firstCommand,
        ]);

        $application = $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );

        $application->get('test:hello');

        try {
            $application->get('test:aliased');

            $this->fail('Expected a command name collision.');
        } catch (Throwable $exception) {
            $this->assertInstanceOf(
                DuplicateCommandNameException::class,
                $exception,
            );

            $this->assertSame(
                'Command name "test:shared" is already registered.',
                $exception->getMessage(),
            );
        }

        $this->assertSame(
            $firstCommand,
            $application->get('test:hello'),
        );

        $this->assertSame(
            $firstCommand,
            $application->get('test:shared'),
        );

        $secondCommand->setAliases([]);

        $this->assertSame(
            $secondCommand,
            $application->get('test:aliased'),
        );
    }

    public function testSupportsLazyCommandResolutionFromContainer(): void
    {
        $factory = new ConsoleFactory();

        $command = new HelloCommand();

        $container = $this->createMock(
            ContainerInterface::class,
        );

        $container->expects($this->atLeastOnce())
            ->method('has')
            ->with(HelloCommand::class)
            ->willReturn(true);

        $container->expects($this->once())
            ->method('get')
            ->with(HelloCommand::class)
            ->willReturn($command);

        $loader = new ContainerCommandLoader(
            $container,
            [
                'test:hello' => HelloCommand::class,
            ],
        );

        $application = $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );

        $firstResolution = $application->get('test:hello');
        $secondResolution = $application->get('test:hello');

        $this->assertSame($command, $firstResolution);
        $this->assertSame($firstResolution, $secondResolution);
    }

    public function testSupportsRepeatedResolutionOfDisabledCommand(): void
    {
        $factory = new ConsoleFactory();

        $firstCommand = $this->createStub(Command::class);

        $firstCommand->method('getName')
            ->willReturn('test:disabled');

        $firstCommand->method('getAliases')
            ->willReturn([]);

        $firstCommand->method('isEnabled')
            ->willReturn(false);

        $secondCommand = clone $firstCommand;

        $loader = $this->createMock(
            CommandLoaderInterface::class,
        );

        $loader->method('getNames')
            ->willReturn(['test:disabled']);

        $loader->method('has')
            ->willReturn(true);

        $loader->expects($this->exactly(2))
            ->method('get')
            ->with('test:disabled')
            ->willReturnOnConsecutiveCalls(
                $firstCommand,
                $secondCommand,
            );

        $application = $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commandLoader: $loader,
        );

        $firstResult = $application->has('test:disabled');
        $secondResult = $application->has('test:disabled');

        $this->assertFalse($firstResult);
        $this->assertFalse($secondResult);
    }
}
