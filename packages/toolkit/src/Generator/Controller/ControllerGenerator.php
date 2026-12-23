<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Controller;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\File\GeneratedFile;
use NomadRelay\Toolkit\Generator\File\GeneratedFileWriter;
use NomadRelay\Toolkit\Generator\Validation\GenerationArgumentValidator;
use Symfony\Component\Filesystem\Path;
use Twig\Environment;
use Twig\Error\Error;

/**
 * Generates HTTP controllers for Community modules.
 *
 * Renders controller templates and delegates filesystem
 * operations to the generated file writer.
 *
 * Existing module source files remain unchanged.
 */
final readonly class ControllerGenerator
{
    private GeneratedFileWriter $writer;

    /**
     * Creates the controller generator.
     *
     * @param FileGenerator $fileGenerator Individual file generation service.
     * @param Environment $twig Template rendering environment.
     * @param GenerationArgumentValidator $validator Generation argument validator.
     */
    public function __construct(
        FileGenerator $fileGenerator,
        private Environment $twig,
        private GenerationArgumentValidator $validator = new GenerationArgumentValidator(),
    ) {
        $this->writer = new GeneratedFileWriter($fileGenerator);
    }

    /**
     * Generates a controller within a Community module.
     *
     * @param string $name Controller name without its suffix.
     * @param string $moduleName Target module name.
     * @param string $baseDirectory Base module directory.
     * @param string $baseNamespace Base module namespace.
     *
     * @return string Generated controller destination path.
     *
     * @throws Error If template rendering fails.
     * @throws InvalidGenerationArgumentException If a generation argument
     *                                              is invalid or the target
     *                                              module is missing.
     */
    public function generate(
        string $name,
        string $moduleName,
        string $baseDirectory,
        string $baseNamespace,
    ): string {
        $this->validator->validateControllerName($name);
        $this->validator->validateModuleName($moduleName);
        $this->validator->validateNamespace($baseNamespace);
        $this->validator->validateBaseDirectory($baseDirectory);

        $this->validateModuleExists($baseDirectory, $moduleName);

        $className = $name . 'Controller';
        $namespace = $baseNamespace . '\\' . $moduleName;

        $path = Path::join(
            $baseDirectory,
            $moduleName,
            'Controller',
            $className . '.php',
        );

        $contents = $this->twig->render(
            'HttpController.php.twig',
            [
                'namespace' => $namespace,
                'moduleName' => $moduleName,
                'className' => $className,
                'attributes' => false,
            ],
        );

        $file = new GeneratedFile(
            path: $path,
            contents: $contents,
        );

        $this->writer->write([$file]);

        return $path;
    }

    /**
     * Ensures that the target module file exists.
     *
     * Module source code is never loaded or executed during validation.
     *
     * @param string $baseDirectory Base module directory.
     * @param string $moduleName Target module name.
     *
     * @throws InvalidGenerationArgumentException If the module file
     *                                             does not exist.
     */
    private function validateModuleExists(
        string $baseDirectory,
        string $moduleName,
    ): void {
        $modulePath = Path::join(
            $baseDirectory,
            $moduleName,
            $moduleName . 'Module.php',
        );

        if (!is_file($modulePath)) {
            throw new InvalidGenerationArgumentException(sprintf(
                'Module "%s" does not exist.',
                $moduleName,
            ));
        }
    }
}
