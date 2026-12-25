<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support;

use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerator;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
use NomadRelay\Toolkit\Tests\Support\Trait\FixtureLoaderTrait;
use Symfony\Component\Filesystem\Path;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Provides shared infrastructure for generator integration tests.
 *
 * Uses the actual Twig templates distributed with the Toolkit
 * and real filesystem services.
 *
 * Temporary directories and cleanup are managed by TestBase.
 */
abstract class GeneratorIntegrationTestCase extends TestBase
{
    use FixtureLoaderTrait;

    /**
     * Creates a Twig environment using bundled generator templates.
     *
     * @param string $directory Template directory relative to templates/.
     *
     * @return Environment Configured Twig environment.
     */
    protected function createBundledTemplateEnvironment(
        string $directory,
    ): Environment {
        $templateDirectory = Path::join(
            dirname(__DIR__, 2),
            'templates',
            $directory,
        );

        return $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );
    }

    /**
     * Creates a module generator using bundled Twig templates.
     */
    protected function createModuleGenerator(): ModuleGenerator
    {
        return new ModuleGenerator(
            new FileGenerator(),
            $this->createBundledTemplateEnvironment('module'),
        );
    }

    /**
     * Creates a controller generator using bundled Twig templates.
     */
    protected function createControllerGenerator(): ControllerGenerator
    {
        return new ControllerGenerator(
            new FileGenerator(),
            $this->createBundledTemplateEnvironment('module'),
        );
    }
}
