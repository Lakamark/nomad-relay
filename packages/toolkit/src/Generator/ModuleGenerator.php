<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator;

use NomadRelay\Generator\FileGenerator;
use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use Symfony\Component\Filesystem\Path;
use Twig\Environment;
use Twig\Error\Error;

/**
 * Generates Community modules from Twig templates.
 *
 * Supports standard modules, HTTP modules with explicit route
 * registration and HTTP modules with attribute-based discovery.
 *
 * Validates generation arguments before rendering the selected
 * template and delegates file creation to FileGenerator.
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
 * @see FileGenerator
 */
final readonly class ModuleGenerator
{
    /**
     * Creates the module generator.
     *
     * @param FileGenerator $fileGenerator File generation service.
     * @param Environment $twig Template rendering environment.
     */
    public function __construct(
        private FileGenerator $fileGenerator,
        private Environment $twig,
    ) {
    }

    /**
     * Generates a Community module using the supplied configuration.
     *
     * The module name determines the destination subdirectory,
     * generated class name and final namespace segment.
     *
     * The template is selected according to the generation options.
     * When no options are supplied, a standard module is generated
     * using the default configuration.
     *
     * In dry-run mode, the intended destination path is returned
     * after successful template rendering. Destination availability
     * and filesystem write permissions are not verified.
     *
     * @param string                  $name          Module name in PascalCase.
     * @param string                  $baseDirectory Base filesystem directory.
     * @param string                  $baseNamespace Base PHP namespace.
     * @param ModuleGenerationOptions $options       Generation options for this call.
     *
     * @return string The intended module file path, including in dry-run mode.
     *
     * @throws InvalidGenerationArgumentException If a generation argument is invalid.
     * @throws FileGenerationException If the destination cannot be created
     *                                 or the generated file cannot be written.
     * @throws Error If the selected Twig template cannot be loaded,
     *               compiled or rendered.
     *
     * @see ModuleGenerationOptions
     */
    public function generate(
        string $name,
        string $baseDirectory,
        string $baseNamespace,
        ModuleGenerationOptions $options = new ModuleGenerationOptions(),
    ): string {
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
            ],
        );

        if ($options->dryRun) {
            return $path;
        }

        $this->fileGenerator->generate(
            path: $path,
            contents: $contents,
        );

        return $path;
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
