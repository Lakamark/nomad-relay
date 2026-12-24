<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Module;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\AbstractGenerator;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerationContext;
use Twig\Error\Error;

/**
 * Generates Community modules from Twig templates.
 *
 * Supports standard modules, HTTP modules with explicit route
 * registration and HTTP modules with attribute-based discovery.
 *
 *  Validates generation arguments before rendering the selected
 *  template and delegates batch file creation to GeneratedFileWriter.
 *
 * Dry-run mode performs validation and template rendering
 * without writing the generated file to the filesystem.
 *
 * Application configuration remains responsible for destination
 * directories, namespace mappings and template availability.
 *
 * Generated modules must be registered explicitly by the application.
 *
 * @see ModuleGenerationOptions
 * @see GeneratedFileWriter
 */
final readonly class ModuleGenerator extends AbstractGenerator
{
    /**
     * Generates a Community module and returns its primary file path.
     *
     * Delegates generation to generateFiles() while preserving the
     * existing single-file API.
     *
     * In dry-run mode, the intended destination path is returned
     * without writing the generated file.
     *
     * @param string $name Module name.
     * @param string $baseDirectory Base filesystem directory.
     * @param string $baseNamespace Base PHP namespace.
     * @param ModuleGenerationOptions $options Generation options.
     *
     * @return string The primary module file path.
     *
     * @throws InvalidGenerationArgumentException If an argument is invalid.
     * @throws FileGenerationException If file generation fails.
     * @throws Error If template rendering fails.
     *
     * @see self::generateFiles()
     */
    public function generate(
        string $name,
        string $baseDirectory,
        string $baseNamespace,
        ModuleGenerationOptions $options = new ModuleGenerationOptions(),
    ): string {
        $result = $this->generateFiles(
            name: $name,
            baseDirectory: $baseDirectory,
            baseNamespace: $baseNamespace,
            options: $options,
        );

        return $result->files[0]->path;
    }

    /**
     * Generates the files associated with a Community module.
     *
     * Validates generation arguments and delegates file preparation
     * to the appropriate generation contexts.
     *
     * The primary module file is always the first entry in the
     * returned collection.
     *
     * Dry-run mode renders all templates and checks destinations without writing files.
     *
     * @param string $name Module name.
     * @param string $baseDirectory Base filesystem directory.
     * @param string $baseNamespace Base PHP namespace.
     * @param ModuleGenerationOptions $options Generation options.
     *
     * @param string|null $controller Optional HTTP controller to include in the same batch.
     *
     * @return ModuleGenerationResult The generated files and execution mode.
     *
     * @throws InvalidGenerationArgumentException If an argument is invalid.
     * @throws FileGenerationException If file generation fails.
     * @throws Error If template rendering fails.
     */
    public function generateFiles(
        string $name,
        string $baseDirectory,
        string $baseNamespace,
        ModuleGenerationOptions $options = new ModuleGenerationOptions(),
        ?string $controller = null,
    ): ModuleGenerationResult {
        $this->validator->validateModuleName($name);
        $this->validator->validateNamespace($baseNamespace);
        $this->validator->validateBaseDirectory($baseDirectory);

        if ($controller !== null) {
            $this->validator->validateControllerName($controller);
            if (!$options->http) {
                throw new InvalidGenerationArgumentException('A controller requires an HTTP module.');
            }
        }

        $files = [
            $this->renderFile(
                new ModuleGenerationContext(
                    moduleName: $name,
                    baseDirectory: $baseDirectory,
                    baseNamespace: $baseNamespace,
                    options: $options,
                ),
            ),
        ];

        if ($options->http) {
            $controllers = [$name];
            if ($controller !== null && $controller !== $name) {
                $controllers[] = $controller;
            }
            foreach ($controllers as $current) {
                $files[] = $this->renderFile(
                    new ControllerGenerationContext(
                        moduleName: $name,
                        controllerName: $current,
                        baseDirectory: $baseDirectory,
                        baseNamespace: $baseNamespace,
                        attributes: $options->attributes,
                        primary: $current === $name,
                    ),
                );
            }
        }

        $result = new ModuleGenerationResult(
            files: $files,
            dryRun: $options->dryRun,
        );

        $this->writeFiles(
            files: $result->files,
            dryRun: $result->dryRun,
        );

        return $result;
    }
}
