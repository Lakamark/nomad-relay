<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Controller;

use DirectoryIterator;
use ReflectionClass;
use ReflectionException;

/**
 * Discovers controller classes within a module's
 * conventional Controller directory.
 *
 * Discovery does not instantiate controllers or
 * inspect their route attributes.
 */
final readonly class ControllerDiscovery
{
    private const string CONTROLLER_DIRECTORY = 'Controller';

    private const string CONTROLLER_SUFFIX = 'Controller.php';

    /**
     * Discovers controller classes associated with a module.
     *
     * Only direct children of the Controller directory
     * are considered.
     *
     * Discovered classes are sorted by their fully qualified
     * class names to ensure deterministic ordering across
     * different filesystems.
     *
     * @param class-string $moduleClass Fully qualified module class name.
     *
     * @return list<class-string> Sorted controller class names.
     *
     * @throws ReflectionException If the module cannot be reflected.
     */
    public function discover(string $moduleClass): array
    {
        $reflection = new ReflectionClass($moduleClass);

        $filename = $reflection->getFileName();

        if ($filename === false) {
            return [];
        }

        $directory = dirname($filename)
            . DIRECTORY_SEPARATOR
            . self::CONTROLLER_DIRECTORY;

        if (is_link($directory) || !is_dir($directory)) {
            return [];
        }

        $controllers = [];

        foreach (new DirectoryIterator($directory) as $file) {
            if ($file->isLink() || !$file->isFile()) {
                continue;
            }

            if (!str_ends_with($file->getFilename(), self::CONTROLLER_SUFFIX)) {
                continue;
            }

            $className = $reflection->getNamespaceName()
                . '\\'
                . self::CONTROLLER_DIRECTORY
                . '\\'
                . $file->getBasename('.php');

            if (!class_exists($className)) {
                continue;
            }

            $controllerReflection = new ReflectionClass($className);

            if (!$controllerReflection->isInstantiable()) {
                continue;
            }

            $controllers[] = $className;
        }

        sort($controllers, SORT_STRING);

        return $controllers;
    }
}
