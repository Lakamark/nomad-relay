<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console\Wizard;

use NomadRelay\Toolkit\Console\Wizard\ModuleWizard;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Tests\Support\GeneratorUnitTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Twig\Error\LoaderError;

/** Exercises installer use without a console command or a Skeleton dependency. */
final class ModuleWizardTest extends GeneratorUnitTestCase
{
    /** An installer can leave HTTP and attribute selection to the developer. */
    public function testCollectsMissingOptions(): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $input = $this->answers("yes\nyes\nyes\n");
        $output = new BufferedOutput();
        $wizard = new ModuleWizard($this->createModuleGenerator([
            'AttributeHttpModule.php.twig' => 'attribute module',
            'HttpController.php.twig' => '{{ routePath }}',
        ]));
        $result = $wizard->run($input, new SymfonyStyle($input, $output), 'Weather', $root, 'App');
        $this->assertNotNull($result);
        $this->assertCount(2, $result->paths());
        $this->assertSame('attribute module', file_get_contents($result->paths()[0]));
        $this->assertSame('/api/weather', file_get_contents($result->paths()[1]));
    }

    /** A failed template must reach the installer without creating a module. */
    public function testPropagatesTemplateFailure(): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $input = $this->answers("yes\n");
        $io = new SymfonyStyle($input, new BufferedOutput());
        $wizard = new ModuleWizard($this->createModuleGenerator([]));
        $this->expectException(LoaderError::class);
        try {
            $wizard->run($input, $io, 'Weather', $root, 'App', new ModuleGenerationOptions());
        } finally {
            $this->assertDirectoryDoesNotExist($root . '/Weather');
        }
    }

    /** Supply scripted input through Symfony's normal interactive stream. */
    private function answers(string $answers): ArrayInput
    {
        $stream = fopen('php://memory', 'r+');
        $this->assertIsResource($stream);
        fwrite($stream, $answers);
        rewind($stream);
        $input = new ArrayInput([]);
        $input->setStream($stream);

        return $input;
    }
}
