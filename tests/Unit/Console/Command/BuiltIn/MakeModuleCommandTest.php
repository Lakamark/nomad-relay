<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Console\Command\BuiltIn;

use NomadRelay\Console\Command\BuiltIn\MakeModuleCommand;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Generator\ModuleGenerator;
use NomadRelay\Tests\Support\TestBase;
use Random\RandomException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Filesystem\Path;
use Twig\Loader\ArrayLoader;

/**
 * Tests the Community module scaffolding command.
 */
final class MakeModuleCommandTest extends TestBase
{
    /**
     * @throws RandomException
     */
    public function testGeneratesModuleSuccessfully(): void
    {
        $directory = $this->tools
            ->filesystem()
            ->createTemporaryDirectory();

        // Exercise wrapping even at SymfonyStyle's maximum line length.
        $directory = Path::join($directory, str_repeat('dashboard-', 6));
        $command = $this->createCommand($directory);

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run([
            'name' => 'Weather',
        ]);

        $expectedPath = Path::join(
            $directory,
            'Weather',
            'WeatherModule.php',
        );

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertFileExists($expectedPath);

        $this->assertSame(
            'Generated module',
            file_get_contents($expectedPath),
        );

        $this->assertStringContainsString(
            'Module generated successfully:',
            $result->getOutput(),
        );

        $this->assertOutputContainsPath($expectedPath, $result->getOutput());
    }

    public function testConfiguresRequiredModuleNameArgument(): void
    {
        $command = $this->createCommand('Modules', []);

        $this->assertSame(
            'make:module',
            $command->getName(),
        );

        $definition = $command->getDefinition();

        $this->assertTrue(
            $definition->hasArgument('name'),
        );

        $this->assertTrue(
            $definition->getArgument('name')->isRequired(),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsInvalidModuleName(): void
    {
        $directory = $this->tools
            ->filesystem()
            ->createTemporaryDirectory();

        $command = $this->createCommand($directory);

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run([
            'name' => 'weather',
        ]);

        $this->assertSame(
            Command::INVALID,
            $result->statusCode,
        );

        $this->assertStringContainsString(
            'Invalid module name "weather".',
            $result->getOutput(),
        );

        $this->assertDirectoryDoesNotExist(
            Path::join($directory, 'weather'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsExistingModuleFile(): void
    {
        $directory = $this->tools
            ->filesystem()
            ->createTemporaryDirectory();

        $fileGenerator = new FileGenerator();

        $path = Path::join(
            $directory,
            'Weather',
            'WeatherModule.php',
        );

        $originalContents = 'Existing module contents';

        $fileGenerator->generate(
            path: $path,
            contents: $originalContents,
        );

        $command = $this->createCommand($directory);

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        try {
            $result = $tester->run([
                'name' => 'Weather',
            ]);

            $this->assertSame(
                Command::FAILURE,
                $result->statusCode,
            );

            $this->assertOutputContainsPath($path, $result->getOutput());
        } finally {
            $this->assertFileExists($path);

            $this->assertSame(
                $originalContents,
                file_get_contents($path),
            );
        }
    }

    /**
     * @throws RandomException
     */
    public function testHandlesTemplateRenderingFailure(): void
    {
        $directory = $this->tools
            ->filesystem()
            ->createTemporaryDirectory();

        $command = $this->createCommand($directory, []);

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        try {
            $result = $tester->run([
                'name' => 'Weather',
            ]);

            $this->assertSame(
                Command::FAILURE,
                $result->statusCode,
            );

            $this->assertStringContainsString(
                'Module.php.twig',
                $result->getOutput(),
            );
        } finally {
            $this->assertDirectoryDoesNotExist(
                Path::join($directory, 'Weather'),
            );
        }
    }

    private function assertOutputContainsPath(string $path, string $output): void
    {
        // SymfonyStyle wraps long paths and pads each line to the terminal width.
        $spacing = [" ", "\r", "\n"];

        $this->assertStringContainsString(
            str_replace($spacing, '', $path),
            str_replace($spacing, '', $output),
        );
    }

    /**
     * Creates a module scaffolding command for testing.
     *
     * @param string $directory Base destination directory.
     * @param array<string, string> $templates Available Twig templates.
     *
     * @return MakeModuleCommand The configured command.
     */
    private function createCommand(
        string $directory,
        array $templates = [
            'Module.php.twig' => 'Generated module',
        ],
    ): MakeModuleCommand {
        $twig = $this->tools->twig()->createEnvironment(
            new ArrayLoader($templates),
        );

        return new MakeModuleCommand(
            generator: new ModuleGenerator(
                new FileGenerator(),
                $twig,
            ),
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules\\Community',
        );
    }
}
