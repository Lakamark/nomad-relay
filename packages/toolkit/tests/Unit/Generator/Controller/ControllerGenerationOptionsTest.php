<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Controller;

use NomadRelay\Toolkit\Generator\Controller\ControllerGenerationOptions;
use PHPUnit\Framework\TestCase;

final class ControllerGenerationOptionsTest extends TestCase
{
    public function testUsesDefaultGenerationOptions(): void
    {
        $options = new ControllerGenerationOptions();

        $this->assertFalse($options->dryRun);
        $this->assertFalse($options->attributes);
    }

    public function testAcceptsAttributeBasedRouting(): void
    {
        $options = new ControllerGenerationOptions(
            attributes: true,
        );

        $this->assertFalse($options->dryRun);
        $this->assertTrue($options->attributes);
    }

    public function testAcceptsCombinedGenerationOptions(): void
    {
        $options = new ControllerGenerationOptions(
            dryRun: true,
            attributes: true,
        );

        $this->assertTrue($options->dryRun);
        $this->assertTrue($options->attributes);
    }
}
