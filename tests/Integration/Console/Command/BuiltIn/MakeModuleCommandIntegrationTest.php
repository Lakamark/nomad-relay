<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Console\Command\BuiltIn\MakeModuleCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Generator\ModuleGenerator;
use NomadRelay\Tests\Support\TestBase;
use Random\RandomException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Filesystem\Path;
use Twig\Loader\FilesystemLoader;

/**
 * Tests module scaffolding through the console application.
 */
final class MakeModuleCommandIntegrationTest extends TestBase
{
    /**
     * @throws RandomException
     */
    public function testGeneratesModuleThroughConsoleApplication(): void
    {
        $directory = $this->tools
            ->filesystem()
            ->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 5),
            'templates',
            'module',
        );

        $twig = $this->tools->twig()->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

        $command = new MakeModuleCommand(
            generator: $generator,
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules\\Community',
        );

        $application = new ConsoleFactory()->create(
            name: 'NomadRelay',
            version: 'test',
            commands: [$command],
        );

        $tester = $this->tools
            ->console()
            ->createApplicationTester($application);

        $statusCode = $tester->run([
            'command' => 'make:module',
            'name' => 'Weather',
        ]);

        $expectedPath = Path::join(
            $directory,
            'Weather',
            'WeatherModule.php',
        );

        $fixturePath = Path::join(
            dirname(__DIR__, 4),
            'Fixtures',
            'Generator',
            'WeatherModule.php',
        );

        $this->assertSame(
            Command::SUCCESS,
            $statusCode,
        );

        $this->assertFileExists($expectedPath);
        $this->assertFileExists($fixturePath);

        $expectedContents = file_get_contents($fixturePath);

        $this->assertNotFalse($expectedContents);

        $this->assertSame(
            $expectedContents,
            file_get_contents($expectedPath),
        );

        $this->assertStringContainsString(
            'Module generated successfully:',
            $tester->getDisplay(),
        );
    }
}
