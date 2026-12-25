<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Controller;

use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Tests\Fixtures\Container\TestNotFoundException;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ContainerMockTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

#[CoversClass(ControllerResolver::class)]
final class ControllerResolverTest extends TestBase
{
    use ContainerMockTrait;

    public function testReturnsEmptyListWithoutAccessingContainer(): void
    {
        $container = $this->createUnusedContainer();

        $resolver = new ControllerResolver($container);

        $controllers = $resolver->resolve([]);

        $this->assertSame([], $controllers);
    }

    public function testPropagatesContainerNotFoundException(): void
    {
        $cause = new TestNotFoundException(
            'Controller entry not found.',
        );

        $container = $this->createMock(ContainerInterface::class);

        $container->expects($this->once())
            ->method('get')
            ->with(ForecastController::class)
            ->willThrowException($cause);

        $resolver = new ControllerResolver($container);

        try {
            $resolver->resolve([
                ForecastController::class,
            ]);
        } catch (NotFoundExceptionInterface $exception) {
            $this->assertSame($cause, $exception);

            return;
        }

        $this->fail('Expected a NotFoundExceptionInterface.');
    }
}
