<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Controller;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\AbstractGenerator;
use NomadRelay\Toolkit\Generator\GenerationPath;
use Symfony\Component\Filesystem\Path;
use Twig\Error\Error;

/**
 * Generates HTTP controllers for Community modules.
 *
 * Renders controller templates and delegates filesystem
 * operations to the generated file writer.
 *
 * Existing module source files remain unchanged.
 */
final readonly class ControllerGenerator extends AbstractGenerator
{
    /**
     * Generates a controller within an existing Community module.
     *
     * Validates generation arguments and delegates template
     * preparation to the controller generation context.
     *
     * Dry-run mode renders the template without writing files.
     *
     * @param string $name Controller name without its suffix.
     * @param string $moduleName Target module name.
     * @param string $baseDirectory Base module directory.
     * @param string $baseNamespace Base module namespace.
     * @param ControllerGenerationOptions $options Generation options.
     *
     * @return string Generated controller destination path.
     *
     * @throws Error If template rendering fails.
     * @throws InvalidGenerationArgumentException If a generation
     *         argument is invalid or the target module is missing.
     * @throws FileGenerationException If file generation fails.
     */
    public function generate(
        string $name,
        string $moduleName,
        string $baseDirectory,
        string $baseNamespace,
        ControllerGenerationOptions $options = new ControllerGenerationOptions(),
    ): string {
        $this->validator->validateControllerName($name);
        $this->validator->validateModuleName($moduleName);
        $this->validator->validateNamespace($baseNamespace);
        $this->validator->validateBaseDirectory($baseDirectory);

        $this->validateModuleExists($baseDirectory, $moduleName);

        $context = new ControllerGenerationContext(
            moduleName: $moduleName,
            controllerName: $name,
            baseDirectory: $baseDirectory,
            baseNamespace: $baseNamespace,
            attributes: $options->attributes,
            primary: false,
        );

        $file = $this->renderFile($context);

        $this->writeFiles(
            files: [$file],
            dryRun: $options->dryRun,
        );

        return $file->path;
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
            GenerationPath::moduleDirectory($baseDirectory, $moduleName),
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
