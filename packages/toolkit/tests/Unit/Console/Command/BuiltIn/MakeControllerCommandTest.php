<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console\Command\BuiltIn;

use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeControllerCommand;
use NomadRelay\Toolkit\Tests\Support\GeneratorUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Filesystem\Path;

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

    /** Covers every combination of routing and preview flags. */
    #[DataProvider('modes')]
    public function testGeneratesController(bool $attributes, bool $preview): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $module = $this->createExistingModule($root);
        $path = Path::join($root, 'Weather/Controller/ForecastController.php');
        $generator = $this->createControllerGenerator([
            'HttpController.php.twig' => '{{ namespace }} {{ className }} {{ attributes ? routePath : "plain" }}',
        ]);
        $command = new MakeControllerCommand($generator, $root, 'App');
        $result = $this->console->createCommandTester($command)->run([
            'name' => 'Forecast',
            '--module' => 'Weather',
            '--attributes' => $attributes,
            '--dry-run' => $preview,
        ], interactive: true);

        $this->assertSame(0, $result->statusCode);
        $this->assertStringContainsString($preview ? 'Would generate:' : 'Controller generated', $result->getOutput());
        $this->assertStringContainsString('ForecastController.php', $result->getOutput());
        $this->assertStringNotContainsString('Create module', $result->getOutput());
        $this->assertSame('Existing module contents', file_get_contents($module));
        if ($preview) {
            $this->assertDirectoryDoesNotExist(dirname($path));
        } else {
            $this->assertSame(
                'App\\Weather ForecastController ' . ($attributes ? '/api/weather/forecast' : 'plain'),
                file_get_contents($path),
            );
        }
    }

    /** @return iterable<string, array{bool, bool}> Routing and preview flags. */
    public static function modes(): iterable
    {
        yield 'plain' => [false, false];
        yield 'attributes' => [true, false];
        yield 'preview' => [false, true];
        yield 'attribute preview' => [true, true];
    }

    /** Rejects bad inputs before offering to create a module. */
    #[DataProvider('invalidInputs')]
    public function testRejectsInvalidInputs(string $name, ?string $module): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $command = new MakeControllerCommand($this->createControllerGenerator(), $root, 'App');
        $input = ['name' => $name];
        if ($module !== null) {
            $input['--module'] = $module;
        }
        $result = $this->console->createCommandTester($command)->run($input, interactive: true);
        $this->assertSame(2, $result->statusCode);
        $this->assertStringContainsString('ERROR', $result->getOutput());
        $this->assertStringNotContainsString('Create module', $result->getOutput());
    }

    /** @return iterable<string, array{string, ?string}> Invalid command inputs. */
    public static function invalidInputs(): iterable
    {
        yield 'missing module option' => ['Forecast', null];
        yield 'bad module' => ['Forecast', '../Weather'];
        yield 'bad controller' => ['../Forecast', 'Weather'];
    }

    /** Reports generation failures without changing the parent module. */
    #[DataProvider('failures')]
    public function testReportsFailure(string $failure): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $parent = $this->createExistingModule($root);
        $dir = Path::join($root, 'Weather/Controller');
        $path = Path::join($dir, 'ForecastController.php');
        if ($failure === 'write') {
            $this->filesystem->createFile($dir, 'blocked');
        } elseif ($failure === 'exists') {
            $this->filesystem->createFile($path, 'original');
        }
        $generator = $failure === 'twig' ? $this->createControllerGenerator([]) : $this->createControllerGenerator();
        $command = new MakeControllerCommand($generator, $root, 'App');
        $result = $this->console->createCommandTester($command)->run(['name' => 'Forecast', '--module' => 'Weather']);
        $this->assertSame(1, $result->statusCode);
        $this->assertStringContainsString('ERROR', $result->getOutput());
        $this->assertSame('Existing module contents', file_get_contents($parent));
        if ($failure === 'exists') {
            $this->assertSame('original', file_get_contents($path));
        }
    }

    /** @return iterable<array{string}> Failure sources. */
    public static function failures(): iterable
    {
        yield ['twig'];
        yield ['write'];
        yield ['exists'];
    }
}
