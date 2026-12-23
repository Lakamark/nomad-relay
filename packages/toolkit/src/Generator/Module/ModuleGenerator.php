<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Module;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\File\GeneratedFile;
use NomadRelay\Toolkit\Generator\File\GeneratedFileWriter;
use NomadRelay\Toolkit\Generator\Validation\GenerationArgumentValidator;
use Symfony\Component\Filesystem\Path;
use Twig\Environment;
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
final readonly class ModuleGenerator
{
    private GeneratedFileWriter $writer;

    /**
     * Creates the module generator.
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
     * Validates generation arguments and renders the required
     * templates before performing filesystem operations.
     *
     * The primary module file is always the first entry in the
     * returned collection.
     *
     * Dry-run mode returns the complete generation result without
     * writing files or verifying destination availability.
     *
     * File creation is delegated to FileGenerator.
     *
     * @param string $name Module name.
     * @param string $baseDirectory Base filesystem directory.
     * @param string $baseNamespace Base PHP namespace.
     * @param ModuleGenerationOptions $options Generation options.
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
    ): ModuleGenerationResult {
        $this->validator->validateModuleName($name);
        $this->validator->validateNamespace($baseNamespace);
        $this->validator->validateBaseDirectory($baseDirectory);

        $className = $name . 'Module';
        $namespace = $baseNamespace . '\\' . $name;

        $path = Path::join(
            $baseDirectory,
            $name,
            $className . '.php',
        );

        $template = match (true) {
            $options->attributes => 'AttributeHttpModule.php.twig',
            $options->http => 'HttpModule.php.twig',
            default => 'Module.php.twig',
        };

        $contents = $this->twig->render(
            $template,
            [
                'namespace' => $namespace,
                'className' => $className,
                'moduleName' => $name,
            ],
        );

        $files = [
            new GeneratedFile(
                path: $path,
                contents: $contents,
            ),
        ];

        if ($options->http) {
            $controllerClassName = $name . 'Controller';

            $controllerPath = Path::join(
                $baseDirectory,
                $name,
                'Controller',
                $controllerClassName . '.php',
            );

            $controllerContents = $this->twig->render(
                'HttpController.php.twig',
                [
                    'namespace' => $namespace,
                    'moduleName' => $name,
                    'className' => $controllerClassName,
                    'attributes' => $options->attributes,
                ],
            );

            $files[] = new GeneratedFile(
                path: $controllerPath,
                contents: $controllerContents,
            );
        }

        $result = new ModuleGenerationResult(
            files: $files,
            dryRun: $options->dryRun,
        );

        if ($result->dryRun) {
            return $result;
        }

        $this->writer->write($result->files);

        return $result;
    }
}
