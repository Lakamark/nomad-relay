<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support;

use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerator;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Provides shared infrastructure for generator unit tests.
 *
 * Uses in-memory Twig templates to isolate generator behavior
 * from the templates distributed with the Toolkit.
 *
 * Temporary directories and filesystem cleanup are managed
 * by the shared test infrastructure.
 */
abstract class GeneratorUnitTestCase extends TestBase
{
    /**
     * Creates a Twig environment with in-memory templates.
     *
     * @param array<string, string> $templates Template names and contents.
     *
     * @return Environment Configured Twig environment.
     */
    protected function createTemplateEnvironment(
        array $templates,
    ): Environment {
        return $this->twig->createEnvironment(
            new ArrayLoader($templates),
        );
    }

    /**
     * Creates a module generator with configurable templates.
     *
     * Pass an empty array to simulate missing templates.
     *
     * @param array<string, string> $templates Available module templates.
     */
    protected function createModuleGenerator(
        array $templates = [
            'Module.php.twig' => 'Generated {{ className }}',
        ],
    ): ModuleGenerator {
        return new ModuleGenerator(
            new FileGenerator(),
            $this->createTemplateEnvironment($templates),
        );
    }

    /**
     * Creates a controller generator with configurable templates.
     *
     * Pass an empty array to simulate missing templates.
     *
     * @param array<string, string> $templates Available controller templates.
     */
    protected function createControllerGenerator(
        array $templates = [
            'HttpController.php.twig' => 'Generated {{ className }}',
        ],
    ): ControllerGenerator {
        return new ControllerGenerator(
            new FileGenerator(),
            $this->createTemplateEnvironment($templates),
        );
    }
}
