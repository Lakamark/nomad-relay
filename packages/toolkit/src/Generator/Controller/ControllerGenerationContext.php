<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Controller;

use NomadRelay\Toolkit\Contract\Generator\GenerationContextInterface;
use NomadRelay\Toolkit\Generator\GenerationPath;
use Symfony\Component\Filesystem\Path;

/**
 * Provides an immutable generation context for HTTP controllers.
 *
 * Supports primary module controllers and additional controllers
 * generated within existing modules.
 */
final readonly class ControllerGenerationContext implements GenerationContextInterface
{
    private const string TEMPLATE = 'HttpController.php.twig';
    private const string CONTROLLER_DIRECTORY = 'Controller';
    private const string CONTROLLER_SUFFIX = 'Controller';
    private const string ROUTE_PREFIX = '/api';
    private const string ROUTE_ACTION = 'index';

    /**
     * Creates a controller generation context.
     *
     * @param string $moduleName Target module name.
     * @param string $controllerName Controller name without its suffix.
     * @param string $baseDirectory Base module directory.
     * @param string $baseNamespace Base module namespace.
     * @param bool $attributes Enable attribute-based routing.
     * @param bool $primary Whether this is the primary module controller.
     */
    public function __construct(
        private string $moduleName,
        private string $controllerName,
        private string $baseDirectory,
        private string $baseNamespace,
        private bool $attributes = false,
        private bool $primary = false,
    ) {
    }

    /**
     * Returns the bundled HTTP controller template.
     */
    public function template(): string
    {
        return self::TEMPLATE;
    }

    /**
     * Returns the controller destination within its parent module.
     *
     * Supports relative and absolute base directories without
     * creating files or directories.
     */
    public function destination(): string
    {
        return Path::join(
            GenerationPath::moduleDirectory($this->baseDirectory, $this->moduleName),
            self::CONTROLLER_DIRECTORY,
            $this->className() . '.php',
        );
    }

    /**
     * Returns the template variables for the generated controller.
     *
     * Primary controllers expose the module endpoint.
     * Additional controllers expose a dedicated endpoint
     * scoped to their parent module.
     *
     * @return array{
     *     namespace: string,
     *     moduleName: string,
     *     className: string,
     *     attributes: bool,
     *     routeName: string,
     *     routePath: string
     * }
     */
    public function variables(): array
    {
        $module = strtolower($this->moduleName);
        $controller = strtolower($this->controllerName);

        $segments = $this->primary
            ? [$module]
            : [$module, $controller];

        return [
            'namespace' => $this->baseNamespace . '\\' . $this->moduleName,
            'moduleName' => $this->moduleName,
            'className' => $this->className(),
            'attributes' => $this->attributes,
            'routeName' => implode('.', $segments) . '.' . self::ROUTE_ACTION,
            'routePath' => self::ROUTE_PREFIX . '/' . implode('/', $segments),
        ];
    }

    /**
     * Returns the generated controller class name.
     */
    private function className(): string
    {
        return $this->controllerName . self::CONTROLLER_SUFFIX;
    }
}
