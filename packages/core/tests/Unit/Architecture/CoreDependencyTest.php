<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Architecture;

use NomadRelay\Tests\Support\Architecture\NamespaceDependencyInspector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Protects the architectural independence of NomadRelay Core.
 *
 * Production code and tests must remain independent of
 * Toolkit and Skeleton implementations.
 */
final class CoreDependencyTest extends TestCase
{
    /**
     * Namespace prefixes forbidden within NomadRelay Core.
     *
     * @var list<string>
     */
    private const array FORBIDDEN_NAMESPACES = [
        'NomadRelay\\Toolkit',
        'NomadRelay\\Skeleton',
    ];

    /**
     * Verifies that PHP files do not reference forbidden packages.
     */
    #[DataProvider('directoryProvider')]
    public function testDoesNotDependOnExternalNomadRelayPackages(
        string $directory,
    ): void {
        $root = dirname(__DIR__, 3);
        $path = $root . '/' . $directory;

        $this->assertDirectoryExists($path);

        $inspector = new NamespaceDependencyInspector();

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $path,
                RecursiveDirectoryIterator::SKIP_DOTS,
            ),
        );

        $violations = [];
        $inspected = 0;

        foreach ($files as $file) {
            if (!$file instanceof SplFileInfo || !$file->isFile()) {
                continue;
            }

            if (strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $source = file_get_contents($file->getPathname());

            $this->assertNotFalse($source);

            $inspected++;

            $dependencies = $inspector->inspect(
                source: $source,
                forbiddenNamespaces: self::FORBIDDEN_NAMESPACES,
            );

            foreach ($dependencies as $dependency) {
                $relativePath = substr(
                    $file->getPathname(),
                    strlen($root) + 1,
                );

                $violations[] = sprintf(
                    '%s -> %s',
                    str_replace('\\', '/', $relativePath),
                    $dependency,
                );
            }
        }

        $this->assertGreaterThan(0, $inspected);

        sort($violations);

        $this->assertSame(
            [],
            $violations,
            "Forbidden package dependencies detected:\n"
            . implode("\n", $violations),
        );
    }

    /**
     * Provides Core directories subject to dependency rules.
     *
     * @return iterable<string, array{string}>
     */
    public static function directoryProvider(): iterable
    {
        yield 'production source code' => ['src'];
        yield 'automated tests' => ['tests'];
    }
}
