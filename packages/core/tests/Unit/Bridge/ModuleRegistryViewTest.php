<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Bridge;

use NomadRelay\Bridge\ModuleRegistryView;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies read-only access to the application module registry.
 */
#[CoversClass(ModuleRegistryView::class)]
final class ModuleRegistryViewTest extends TestCase
{
    /**
     * Verifies that the view exposes the current activation state
     * of registered modules.
     */
    public function testReflectsModuleActivationState(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.weather',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);

        $view = new ModuleRegistryView($registry);

        $this->assertFalse($view->isEnabled($definition->id));

        $registry->enable($definition->id);

        $this->assertTrue($view->isEnabled($definition->id));

        $registry->disable($definition->id);

        $this->assertFalse($view->isEnabled($definition->id));
    }

    /**
     * Verifies that registry mutation operations are not publicly
     * accessible through the view.
     *
     * @param string $method Registry mutation method.
     */
    #[DataProvider('registryMutationMethodProvider')]
    public function testDoesNotExposeRegistryMutationMethods(
        string $method,
    ): void {
        $view = new ModuleRegistryView(new ModuleRegistry());

        $this->assertFalse(
            is_callable([$view, $method]),
            "The registry view must not expose the $method() method."
        );
    }

    /**
     * Provides registry operations that modify module registration
     * or activation state.
     *
     * @return iterable<string, array{string}>
     */
    public static function registryMutationMethodProvider(): iterable
    {
        yield 'register a module' => ['register'];

        yield 'unregister a module' => ['unregister'];

        yield 'enable a module' => ['enable'];

        yield 'disable a module' => ['disable'];
    }
}
