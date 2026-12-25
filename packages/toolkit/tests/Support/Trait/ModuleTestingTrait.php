<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support\Trait;

use NomadRelay\Toolkit\Testing\ModuleTestApplication;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\GreetingModule;

/**
 * Creates fresh applications for HTTP integration tests.
 */
trait ModuleTestingTrait
{
    /**
     * Creates an isolated application with only the greeting module enabled.
     */
    private function createGreetingApplication(): ModuleTestApplication
    {
        return ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );
    }
}
