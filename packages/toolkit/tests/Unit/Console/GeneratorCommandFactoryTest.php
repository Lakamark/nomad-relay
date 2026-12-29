<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console;

use NomadRelay\Toolkit\Configuration\GeneratorConfig;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeControllerCommand;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeModuleCommand;
use NomadRelay\Toolkit\Console\GeneratorCommandFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;

/**
 * Verifies the creation of Toolkit generator commands
 * from application-provided generator configuration.
 */
final class GeneratorCommandFactoryTest extends TestCase
{
    /**
     * Verifies that the factory creates the supported generator
     * commands with their expected console names.
     */
    public function testCreatesGeneratorCommands(): void
    {
        $config = GeneratorConfig::defaults(__DIR__);

        $factory = new GeneratorCommandFactory();

        $commands = $factory->create($config);

        $this->assertCount(2, $commands);

        $registered = [];

        foreach ($commands as $command) {
            $this->assertInstanceOf(Command::class, $command);

            $name = $command->getName();

            $this->assertNotNull($name);
            $this->assertArrayNotHasKey($name, $registered);

            $registered[$name] = $command;
        }

        $this->assertArrayHasKey('make:module', $registered);
        $this->assertArrayHasKey('make:controller', $registered);

        $this->assertInstanceOf(
            MakeModuleCommand::class,
            $registered['make:module'],
        );

        $this->assertInstanceOf(
            MakeControllerCommand::class,
            $registered['make:controller'],
        );
    }
}
