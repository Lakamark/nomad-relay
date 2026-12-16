<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Container;

use DI\ContainerBuilder;
use DI\DependencyException;
use DI\NotFoundException;
use Exception;
use NomadRelay\Container\CoreServiceDefinitions;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class CoreServiceDefinitionsTest extends TestCase
{
    private ContainerInterface $container;

    /**
     * @throws Exception
     */
    protected function setUp(): void
    {
        parent::setUp();

        $builder = new ContainerBuilder();

        $builder->addDefinitions(
            new CoreServiceDefinitions()->definitions(),
        );

        $this->container = $builder->build();
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function psr17Factories(): iterable
    {
        yield 'response factory' => [ResponseFactoryInterface::class];
        yield 'stream factory' => [StreamFactoryInterface::class];
        yield 'uploaded file factory' => [UploadedFileFactoryInterface::class];
        yield 'server request factory' => [ServerRequestFactoryInterface::class];
    }

    /**
     * @throws NotFoundExceptionInterface
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     * @throws DependencyException
     */
    #[DataProvider('psr17Factories')]
    public function testProvidesSharedPsr17Factory(string $interface): void
    {
        $factory = $this->container->get($interface);

        $this->assertInstanceOf(Psr17Factory::class, $factory);
        $this->assertSame($this->container->get(Psr17Factory::class), $factory);
    }

    /**
     * @throws NotFoundExceptionInterface
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     * @throws DependencyException
     */
    public function testProvidesDefaultNullLogger(): void
    {
        $logger = $this->container->get(LoggerInterface::class);

        $this->assertInstanceOf(NullLogger::class, $logger);
        $this->assertSame($this->container->get(NullLogger::class), $logger);
    }
}
