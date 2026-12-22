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
 * Generates Community module scaffolding.
 *
 * Validates module names, base namespaces and destination
 * directories before rendering the module template.
 *
 * Delegates exclusive file creation to FileGenerator.
 *
 * The destination directory and Twig environment must be
 * supplied by trusted application configuration.
 *
 * This generator does not register modules, modify Composer
 * configuration or discover PSR-4 namespace mappings.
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
     * Generates a Community module file.
     *
     * @param string $name Module name.
     * @param string $baseDirectory Base destination directory.
     * @param string $baseNamespace Base module namespace.
     * @param ModuleGenerationOptions $options Options for this call.
     *
     * @return string The intended file path.
     *
     * @throws InvalidGenerationArgumentException If an argument is invalid.
     * @throws FileGenerationException If file generation fails.
     * @throws Error If template rendering fails.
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

        $contents = $this->twig->render(
            'Module.php.twig',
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
