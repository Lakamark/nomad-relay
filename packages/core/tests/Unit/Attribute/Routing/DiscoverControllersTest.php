<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Attribute\Routing;

use Attribute;
use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class DiscoverControllersTest extends TestCase
{
    public function testCanBeDeclaredOnModuleClass(): void
    {
        $reflection = new ReflectionClass(WeatherModule::class);

        $attributes = $reflection->getAttributes(
            DiscoverControllers::class,
        );

        $this->assertCount(1, $attributes);

        $this->assertSame([], $attributes[0]->getArguments());

        $attribute = $attributes[0]->newInstance();

        $this->assertInstanceOf(
            DiscoverControllers::class,
            $attribute,
        );
    }

    public function testIsRestrictedToClassesAndIsNotRepeatable(): void
    {
        $reflection = new ReflectionClass(DiscoverControllers::class);

        $attributes = $reflection->getAttributes(Attribute::class);

        $this->assertCount(1, $attributes);

        $attribute = $attributes[0]->newInstance();

        $this->assertSame(
            Attribute::TARGET_CLASS,
            $attribute->flags,
        );
    }
}
