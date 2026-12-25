<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Module;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use PHPUnit\Framework\TestCase;

final class ModuleGenerationOptionsTest extends TestCase
{
    public function testUsesStandardModuleDefaults(): void
    {
        $options = new ModuleGenerationOptions();

        $this->assertFalse($options->dryRun);
        $this->assertFalse($options->http);
        $this->assertFalse($options->attributes);
    }

    public function testRejectsAttributesWithoutHttp(): void
    {
        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        new ModuleGenerationOptions(
            attributes: true,
        );
    }

    public function testAcceptsCombinedHttpGenerationOptions(): void
    {
        $options = new ModuleGenerationOptions(
            dryRun: true,
            http: true,
            attributes: true,
        );

        $this->assertTrue($options->dryRun);
        $this->assertTrue($options->http);
        $this->assertTrue($options->attributes);
    }
}
