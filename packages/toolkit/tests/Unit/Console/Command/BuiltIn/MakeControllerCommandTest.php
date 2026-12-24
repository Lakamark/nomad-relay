<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console\Command\BuiltIn;

use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeControllerCommand;
use NomadRelay\Toolkit\Tests\Support\GeneratorUnitTestCase;

/**
 * Tests controller generation through the Toolkit console command.
 */
final class MakeControllerCommandTest extends GeneratorUnitTestCase
{
    /**
     * Verifies the command name and its required controller name argument.
     */
    public function testConfiguresRequiredControllerNameArgument(): void
    {
        $command = new MakeControllerCommand(
            $this->createControllerGenerator(),
            'Modules',
            'App\\Modules',
        );

        $this->assertSame('make:controller', $command->getName());

        $definition = $command->getDefinition();

        $this->assertTrue($definition->hasArgument('name'));
        $this->assertTrue($definition->getArgument('name')->isRequired());
    }
}
