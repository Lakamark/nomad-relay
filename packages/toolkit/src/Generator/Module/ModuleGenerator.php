<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Module;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\File\GeneratedFile;
use NomadRelay\Toolkit\Generator\File\GeneratedFileWriter;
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
     */
    public function __construct(
        FileGenerator $fileGenerator,
        private Environment $twig,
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
        $this->validateName($name);
        $this->validateNamespace($baseNamespace);
        $this->validateBaseDirectory($baseDirectory);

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

    /**
     * Validates the module name.
     *
     * @param string $name Module name to validate.
     *
     * @throws InvalidGenerationArgumentException If the name is invalid
     *                                            or reserved.
     */
    private function validateName(string $name): void
    {
        if (preg_match('/\A[A-Z][A-Za-z0-9]*\z/', $name) !== 1) {
            throw new InvalidGenerationArgumentException(sprintf(
                'Invalid module name "%s".',
                $name,
            ));
        }

        if (preg_match('/\A(?:CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])\z/i', $name) === 1) {
            throw new InvalidGenerationArgumentException(sprintf(
                'Module name "%s" is reserved.',
                $name,
            ));
        }
    }

    /**
     * Validates the base module namespace.
     *
     * @param string $namespace Base namespace to validate.
     *
     * @throws InvalidGenerationArgumentException If the namespace is invalid.
     */
    private function validateNamespace(string $namespace): void
    {
        foreach (explode('\\', $namespace) as $segment) {
            if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $segment) !== 1) {
                throw new InvalidGenerationArgumentException(sprintf(
                    'Invalid module namespace "%s".',
                    $namespace,
                ));
            }
        }
    }

    /**
     * Validates the base destination directory.
     *
     * @param string $directory Base directory to validate.
     *
     * @throws InvalidGenerationArgumentException If the directory is invalid.
     */
    private function validateBaseDirectory(string $directory): void
    {
        if (trim($directory) === '') {
            throw new InvalidGenerationArgumentException(
                'The base directory must not be empty.',
            );
        }

        if (str_contains($directory, "\0")) {
            throw new InvalidGenerationArgumentException(
                'The base directory must not contain null bytes.',
            );
        }

        if (preg_match('/\A[a-zA-Z0-9+.-]+:\/\//', $directory) === 1) {
            throw new InvalidGenerationArgumentException(
                'Stream wrappers are not supported.',
            );
        }
    }
}
