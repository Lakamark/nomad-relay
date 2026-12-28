<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Contracts\Bridge;

use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use NomadRelay\Modules\ModuleRegistryView;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use SensitiveParameter;

/**
 * Verifies the public application provider contract.
 */
final class ApplicationProviderInterfaceTest extends TestCase
{
    /**
     * Verifies that application providers receive resolved environment
     * values and a read-only view of the application module registry
     * to register service definitions.
     */
    public function testDefinesApplicationServiceRegistrationContract(): void
    {
        $this->assertTrue(
            interface_exists(ApplicationProviderInterface::class),
            'The application provider contract must exist.'
        );

        $contract = new ReflectionClass(
            ApplicationProviderInterface::class
        );

        $this->assertTrue($contract->hasMethod('register'));

        $method = $contract->getMethod('register');

        $this->assertTrue($method->isPublic());
        $this->assertFalse($method->isStatic());
        $this->assertSame(2, $method->getNumberOfParameters());
        $this->assertSame(2, $method->getNumberOfRequiredParameters());

        $parameters = $method->getParameters();

        $this->assertSame('environment', $parameters[0]->getName());
        $this->assertSame('array', (string) $parameters[0]->getType());

        $this->assertCount(
            1,
            $parameters[0]->getAttributes(SensitiveParameter::class)
        );

        $this->assertSame('modules', $parameters[1]->getName());

        $this->assertSame(
            ModuleRegistryView::class,
            (string) $parameters[1]->getType(),
            'Application providers must receive a read-only module registry view.'
        );

        $this->assertSame('array', (string) $method->getReturnType());
    }
}
