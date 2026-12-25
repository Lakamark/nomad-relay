<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Architecture;

use NomadRelay\Tests\Support\Architecture\NamespaceDependencyInspector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests namespace dependency inspection across PHP syntax,
 * grouped imports and unrelated namespace references.
 */
final class NamespaceDependencyInspectorTest extends TestCase
{
    /**
     * Verifies that direct Toolkit imports are detected.
     */
    public function testDetectsForbiddenToolkitImport(): void
    {
        $source = <<<'PHP'
        <?php

        namespace Example;

        use NomadRelay\Toolkit\Testing\ModuleTestApplication;
        PHP;

        $inspector = new NamespaceDependencyInspector();

        $dependencies = $inspector->inspect(
            source: $source,
            forbiddenNamespaces: [
                'NomadRelay\\Toolkit',
            ],
        );

        $this->assertSame(
            ['NomadRelay\\Toolkit\\Testing\\ModuleTestApplication'],
            $dependencies,
        );
    }

    /**
     * Verifies forbidden namespace detection across PHP syntax
     * while ignoring unrelated references and documentation.
     *
     * @param list<string> $expectedDependencies
     */
    #[DataProvider('namespaceReferenceProvider')]
    public function testInspectsNamespaceReferences(
        string $source,
        array $expectedDependencies,
    ): void {
        $inspector = new NamespaceDependencyInspector();

        $dependencies = $inspector->inspect(
            source: "<?php\n" . $source,
            forbiddenNamespaces: [
                'NomadRelay\\Toolkit',
                'NomadRelay\\Skeleton',
            ],
        );

        $this->assertSame($expectedDependencies, $dependencies);
    }

    /**
     * Provides namespace references and expected violations.
     *
     * @return iterable<string, array{string, list<string>}>
     */
    public static function namespaceReferenceProvider(): iterable
    {
        yield 'direct import' => [
            'use NomadRelay\Toolkit\Testing\ModuleTestApplication;',
            ['NomadRelay\Toolkit\Testing\ModuleTestApplication'],
        ];

        yield 'aliased import' => [
            'use NomadRelay\Toolkit\Testing\ModuleTestApplication as TestApp;',
            ['NomadRelay\Toolkit\Testing\ModuleTestApplication'],
        ];

        yield 'fully qualified instantiation' => [
            'new \NomadRelay\Toolkit\Example();',
            ['NomadRelay\Toolkit\Example'],
        ];

        yield 'static method call' => [
            '\NomadRelay\Toolkit\Example::create();',
            ['NomadRelay\Toolkit\Example'],
        ];

        yield 'class constant reference' => [
            '\NomadRelay\Toolkit\Example::class;',
            ['NomadRelay\Toolkit\Example'],
        ];

        yield 'case insensitive namespace' => [
            'use nomadrelay\toolkit\Example;',
            ['nomadrelay\toolkit\Example'],
        ];

        yield 'forbidden skeleton dependency' => [
            'use NomadRelay\Skeleton\Application;',
            ['NomadRelay\Skeleton\Application'],
        ];

        yield 'allowed Core dependency' => [
            'use NomadRelay\Routing\Router;',
            [],
        ];

        yield 'similar namespace prefix' => [
            'use NomadRelay\ToolkitExtension\Example;',
            [],
        ];

        yield 'single line comment' => [
            '// use NomadRelay\Toolkit\Example;',
            [],
        ];

        yield 'documentation comment' => [
            '/** @see NomadRelay\Toolkit\Example */',
            [],
        ];

        yield 'string literal' => [
            '$class = "NomadRelay\Toolkit\Example";',
            [],
        ];

        yield 'grouped forbidden imports' => [
            'use NomadRelay\Toolkit\{Generator\Example, Testing\TestApp};',
            [
                'NomadRelay\Toolkit\Generator\Example',
                'NomadRelay\Toolkit\Testing\TestApp',
            ],
        ];

        yield 'mixed grouped imports' => [
            'use NomadRelay\{Routing\Router, Toolkit\Testing\TestApp};',
            ['NomadRelay\Toolkit\Testing\TestApp'],
        ];

        yield 'grouped imports with aliases' => [
            'use NomadRelay\Toolkit\{Generator\Example as Generator, Testing\TestApp as App};',
            [
                'NomadRelay\Toolkit\Generator\Example',
                'NomadRelay\Toolkit\Testing\TestApp',
            ],
        ];

        yield 'multiline grouped imports' => [
            <<<'PHP'
    use NomadRelay\Toolkit\{
        Generator\Example,
        Testing\TestApp,
    };
    PHP,
            [
                'NomadRelay\Toolkit\Generator\Example',
                'NomadRelay\Toolkit\Testing\TestApp',
            ],
        ];

        yield 'grouped imports with comments' => [
            <<<'PHP'
    use NomadRelay\Toolkit\{
        // Generator dependency.
        Generator\Example,

        /* Testing dependency. */
        Testing\TestApp,
    };
    PHP,
            [
                'NomadRelay\Toolkit\Generator\Example',
                'NomadRelay\Toolkit\Testing\TestApp',
            ],
        ];

        yield 'function import' => [
            'use function NomadRelay\Toolkit\createModule;',
            ['NomadRelay\Toolkit\createModule'],
        ];

        yield 'constant import' => [
            'use const NomadRelay\Toolkit\VERSION;',
            ['NomadRelay\Toolkit\VERSION'],
        ];

        yield 'mixed grouped function and constant imports' => [
            <<<'PHP'
    use NomadRelay\Toolkit\{
        Generator\Example,
        function createModule,
        const VERSION,
    };
    PHP,
            [
                'NomadRelay\Toolkit\Generator\Example',
                'NomadRelay\Toolkit\createModule',
                'NomadRelay\Toolkit\VERSION',
            ],
        ];

        yield 'multiple forbidden namespaces' => [
            <<<'PHP'
    use NomadRelay\Toolkit\Generator\Example;
    use NomadRelay\Skeleton\Application;
    PHP,
            [
                'NomadRelay\Toolkit\Generator\Example',
                'NomadRelay\Skeleton\Application',
            ],
        ];

        yield 'multiple allowed namespaces' => [
            <<<'PHP'
    use NomadRelay\Routing\Router;
    use NomadRelay\Application\Application;
    use Symfony\Component\HttpFoundation\Request;
    PHP,
            [],
        ];

        yield 'unrelated vendor with similar namespace' => [
            'use AnotherVendor\NomadRelay\Toolkit\Example;',
            [],
        ];

        yield 'empty PHP source' => [
            '',
            [],
        ];
    }
}
