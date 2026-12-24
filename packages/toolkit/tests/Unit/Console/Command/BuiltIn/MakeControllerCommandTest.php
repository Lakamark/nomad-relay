<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console\Command\BuiltIn;

use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeControllerCommand;
use NomadRelay\Toolkit\Tests\Support\GeneratorUnitTestCase;
use NomadRelay\Toolkit\Console\Wizard\ControllerWizard;
use NomadRelay\Toolkit\Console\Wizard\ModuleWizard;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerator;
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
            $this->wizard($this->createControllerGenerator()),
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
        $command = new MakeControllerCommand($this->wizard($generator), $root, 'App');
        $result = $this->console->createCommandTester($command)->run([
            'name' => 'Forecast',
            '--module' => 'Weather',
            '--attributes' => $attributes,
            '--dry-run' => $preview,
        ], interactive: true);

        $this->assertSame(0, $result->statusCode);
        $this->assertStringContainsString($preview ? 'Would generate:' : 'Controller generated', $result->getOutput());
        $this->assertStringContainsString('ForecastController.php', $result->getOutput());
        $this->assertStringNotContainsString('Create HTTP module', $result->getOutput());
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
        $command = new MakeControllerCommand($this->wizard($this->createControllerGenerator()), $root, 'App');
        $input = ['name' => $name];
        if ($module !== null) {
            $input['--module'] = $module;
        }
        $result = $this->console->createCommandTester($command)->run($input, interactive: true);
        $this->assertSame(2, $result->statusCode);
        $this->assertStringContainsString('ERROR', $result->getOutput());
        $this->assertStringNotContainsString('Create HTTP module', $result->getOutput());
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
        $command = new MakeControllerCommand($this->wizard($generator), $root, 'App');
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

    /** Exercises the missing-module flow with scripted answers. */
    #[DataProvider('decisions')]
    public function testMissingModule(
        string $name,
        ?string $answer,
        bool $preview,
        bool $attributes,
        int $status,
    ): void {
        $root = $this->filesystem->createTemporaryDirectory();
        $command = new MakeControllerCommand($this->wizard($this->createControllerGenerator(), [
            'HttpModule.php.twig' => 'manual',
            'AttributeHttpModule.php.twig' => 'automatic',
            'HttpController.php.twig' => '{{ routePath }}',
        ]), $root, 'App');
        $result = $this->console->createCommandTester($command)->run(
            ['name' => $name, '--module' => 'Weather', '--attributes' => $attributes, '--dry-run' => $preview],
            interactiveInputs: $answer === null ? [] : [$answer],
            interactive: $answer !== null,
        );
        $output = $result->getOutput();
        $this->assertSame($status, $result->statusCode, $output);
        $prompt = $preview ? "Preview HTTP module" : "Create HTTP module";
        $this->assertSame($answer !== null, str_contains($output, $prompt));
        $dir = Path::join($root, 'Weather');
        if ($status !== 0 || $preview) {
            $this->assertDirectoryDoesNotExist($dir);
        }
        if ($status !== 0) {
            $this->assertStringContainsString('make:module Weather --http', $output);
            if ($name !== 'Weather') {
                $this->assertStringContainsString('make:controller Forecast --module=Weather', $output);
            }
            return;
        }
        $this->assertStringContainsString('WeatherModule.php', $output);
        $this->assertSame(1, substr_count($output, 'WeatherController.php'));
        if ($name !== 'Weather') {
            $this->assertStringContainsString('ForecastController.php', $output);
        }
        if (!$preview) {
            $this->assertSame($attributes ? 'automatic' : 'manual', file_get_contents("$dir/WeatherModule.php"));
            $this->assertSame('/api/weather', file_get_contents("$dir/Controller/WeatherController.php"));
            if ($name !== 'Weather') {
                $this->assertSame('/api/weather/forecast', file_get_contents("$dir/Controller/ForecastController.php"));
            }
        }
    }

    /** @return iterable<string, array{string, ?string, bool, bool, int}> Scripted decisions and exit codes. */
    public static function decisions(): iterable
    {
        yield 'unattended' => ['Forecast', null, false, false, 2];
        yield 'decline' => ['Forecast', 'no', false, true, 2];
        yield 'default decline' => ['Forecast', '', false, false, 2];
        yield 'accept' => ['Forecast', 'yes', false, false, 0];
        yield 'attributes' => ['Forecast', 'yes', false, true, 0];
        yield 'primary' => ['Weather', 'yes', false, true, 0];
        yield 'preview' => ['Forecast', 'yes', true, true, 0];
    }

    /** A conflict on the last destination must prevent earlier writes. */
    public function testWizardChecksTheWholeBatchBeforeWriting(): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $dir = Path::join($root, 'Weather');
        $path = "$dir/Controller/ForecastController.php";
        $this->filesystem->createFile($path, 'keep');
        $command = new MakeControllerCommand($this->wizard($this->createControllerGenerator(), [
            'HttpModule.php.twig' => 'module',
            'HttpController.php.twig' => 'controller',
        ]), $root, 'App');
        $result = $this->console->createCommandTester($command)->run(
            ['name' => 'Forecast', '--module' => 'Weather'],
            interactiveInputs: ['yes'],
            interactive: true,
        );
        $this->assertSame(1, $result->statusCode);
        $this->assertStringContainsString('already exists', $result->getOutput());
        $this->assertFileDoesNotExist("$dir/WeatherModule.php");
        $this->assertFileDoesNotExist("$dir/Controller/WeatherController.php");
        $this->assertSame('keep', file_get_contents($path));
    }

    /** @param array<string, string> $templates Templates for optional module creation. */
    private function wizard(ControllerGenerator $generator, array $templates = []): ControllerWizard
    {
        return new ControllerWizard($generator, new ModuleWizard($this->createModuleGenerator($templates)));
    }
}
