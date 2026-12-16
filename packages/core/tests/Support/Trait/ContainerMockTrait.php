<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support\Trait;

use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * Provides reusable PSR-11 container mocks.
 *
 * Simplifies the creation of container mocks with predefined
 * service resolution expectations.
 *
 * @phpstan-require-extends TestCase
 */
trait ContainerMockTrait
{
    /**
     * Creates a container that must not resolve any services.
     *
     * Configures the container mock to expect no calls to its
     * get() method during test execution.
     *
     * Useful for testing disabled modules, early validation failures,
     * and operations that must not trigger service resolution.
     *
     * @return ContainerInterface Configured container mock.
     *
     * @throws Exception If the container mock cannot be created.
     */
    protected function createUnusedContainer(): ContainerInterface
    {
        $container = $this->createMock(ContainerInterface::class);

        $container
            ->expects($this->never())
            ->method('get');

        return $container;
    }

    /**
     * Creates a container that resolves a single service once.
     *
     * Configures the container mock to expect exactly one call
     * to its get() method with the specified service identifier.
     *
     * Returns the provided service instance without creating
     * or resolving additional instances.
     *
     * @param string $id Expected service identifier.
     * @param object $service Service instance returned by the container.
     *
     * @return ContainerInterface Configured container mock.
     *
     * @throws Exception If the container mock cannot be created.
     */
    protected function createSingleServiceContainer(
        string $id,
        object $service,
    ): ContainerInterface {
        $container = $this->createMock(ContainerInterface::class);

        $container
            ->expects($this->once())
            ->method('get')
            ->with($id)
            ->willReturn($service);

        return $container;
    }
}
