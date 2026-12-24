<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Module;

use NomadRelay\Toolkit\Contract\Generator\GenerationContextInterface;
use NomadRelay\Toolkit\Generator\GenerationPath;
use Symfony\Component\Filesystem\Path;

/**
 * Provides an immutable generation context for Community modules.
 *
 * Selects the appropriate Twig template according to the
 * module generation options.
 *
 * @see ModuleGenerationOptions
 */
final readonly class ModuleGenerationContext implements GenerationContextInterface
{
    private const string STANDARD_TEMPLATE = 'Module.php.twig';
    private const string HTTP_TEMPLATE = 'HttpModule.php.twig';
    private const string ATTRIBUTE_HTTP_TEMPLATE = 'AttributeHttpModule.php.twig';
    private const string MODULE_SUFFIX = 'Module';

    /**
     * Creates a module generation context.
     *
     * @param string $moduleName Module name without its suffix.
     * @param string $baseDirectory Base module directory.
     * @param string $baseNamespace Base module namespace.
     * @param ModuleGenerationOptions $options Generation options.
     */
    public function __construct(
        private string $moduleName,
        private string $baseDirectory,
        private string $baseNamespace,
        private ModuleGenerationOptions $options = new ModuleGenerationOptions(),
    ) {
    }

    /**
     * Returns the bundled template matching the generation mode.
     *
     * Preview mode does not affect template selection.
     */
    public function template(): string
    {
        return match (true) {
            $this->options->attributes => self::ATTRIBUTE_HTTP_TEMPLATE,
            $this->options->http => self::HTTP_TEMPLATE,
            default => self::STANDARD_TEMPLATE,
        };
    }

    /**
     * Returns the module destination within the base directory.
     *
     * Supports relative and absolute paths without performing
     * filesystem operations.
     */
    public function destination(): string
    {
        return Path::join(
            GenerationPath::moduleDirectory($this->baseDirectory, $this->moduleName),
            $this->className() . '.php',
        );
    }

    /**
     * Returns the template variables for the generated module.
     *
     * All module generation modes share the same namespace,
     * class name and module name conventions.
     *
     * @return array{
     *     namespace: string,
     *     className: string,
     *     moduleName: string
     * }
     */
    public function variables(): array
    {
        return [
            'namespace' => $this->baseNamespace . '\\' . $this->moduleName,
            'className' => $this->className(),
            'moduleName' => $this->moduleName,
        ];
    }

    /**
     * Returns the generated module class name.
     */
    private function className(): string
    {
        return $this->moduleName . self::MODULE_SUFFIX;
    }
}
