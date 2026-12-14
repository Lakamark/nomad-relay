<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http\Middleware;

use NomadRelay\Exception\Http\InvalidMiddlewareDefinitionException;
use NomadRelay\Http\Middleware\MiddlewareDefinition;
use NomadRelay\Http\Middleware\MiddlewareOrigin;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\MiddlewareInterface;

#[CoversClass(MiddlewareDefinition::class)]
final class MiddlewareDefinitionTest extends TestCase
{
    public function testCreatesCommunityMiddlewareDefinition(): void
    {
        $middleware = $this->createStub(MiddlewareInterface::class);

        $definition = new MiddlewareDefinition(
            id: 'acme.authentication',
            middleware: $middleware,
            origin: MiddlewareOrigin::Community,
        );

        $this->assertSame('acme.authentication', $definition->id);
        $this->assertSame($middleware, $definition->middleware);
        $this->assertSame(
            MiddlewareOrigin::Community,
            $definition->origin,
        );
    }

    #[DataProvider('invalidIdentifierProvider')]
    public function testRejectsInvalidIdentifier(string $id): void
    {
        $middleware = $this->createStub(MiddlewareInterface::class);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        new MiddlewareDefinition(
            id: $id,
            middleware: $middleware,
            origin: MiddlewareOrigin::Community,
        );
    }

    #[DataProvider('validIdentifierProvider')]
    public function testAcceptsValidIdentifier(string $id): void
    {
        $middleware = $this->createStub(MiddlewareInterface::class);

        $definition = new MiddlewareDefinition(
            id: $id,
            middleware: $middleware,
            origin: MiddlewareOrigin::Community,
        );

        $this->assertSame($id, $definition->id);
    }

    #[DataProvider('reservedIdentifierProvider')]
    public function testRejectsReservedCommunityIdentifier(string $id): void
    {
        $middleware = $this->createStub(MiddlewareInterface::class);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        new MiddlewareDefinition(
            id: $id,
            middleware: $middleware,
            origin: MiddlewareOrigin::Community,
        );
    }

    #[DataProvider('builtInIdentifierProvider')]
    public function testAcceptsReservedBuiltInIdentifier(string $id): void
    {
        $middleware = $this->createStub(MiddlewareInterface::class);

        $definition = new MiddlewareDefinition(
            id: $id,
            middleware: $middleware,
            origin: MiddlewareOrigin::BuiltIn,
        );

        $this->assertSame($id, $definition->id);
        $this->assertSame($middleware, $definition->middleware);
        $this->assertSame(MiddlewareOrigin::BuiltIn, $definition->origin);
    }

    #[DataProvider('nonReservedBuiltInIdentifierProvider')]
    public function testRejectsNonReservedBuiltInIdentifier(string $id): void
    {
        $middleware = $this->createStub(MiddlewareInterface::class);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        new MiddlewareDefinition(
            id: $id,
            middleware: $middleware,
            origin: MiddlewareOrigin::BuiltIn,
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIdentifierProvider(): iterable
    {
        yield 'empty identifier' => [''];
        yield 'missing vendor' => ['authentication'];
        yield 'empty vendor' => ['.authentication'];
        yield 'empty name' => ['acme.'];
        yield 'uppercase vendor' => ['Acme.authentication'];
        yield 'uppercase name' => ['acme.Authentication'];
        yield 'numeric vendor prefix' => ['1acme.authentication'];
        yield 'numeric name prefix' => ['acme.1authentication'];
        yield 'underscore' => ['acme.request_id'];
        yield 'multiple separators' => ['acme.http.authentication'];
        yield 'leading whitespace' => [' acme.authentication'];
        yield 'trailing whitespace' => ['acme.authentication '];
        yield 'trailing newline' => ["acme.authentication\n"];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validIdentifierProvider(): iterable
    {
        yield 'standard identifier' => ['acme.authentication'];
        yield 'single characters' => ['a.b'];
        yield 'hyphenated vendor' => ['acme-tools.authentication'];
        yield 'hyphenated name' => ['acme.request-id'];
        yield 'numeric vendor suffix' => ['acme2.authentication'];
        yield 'numeric name suffix' => ['acme.cache2'];
        yield 'combined identifier' => ['acme-tools2.rate-limit2'];
        yield 'similar reserved vendor' => ['nomadrelay-tools.cache'];
        yield 'reserved vendor with numeric suffix' => ['nomadrelay2.cache'];
        yield 'reserved vendor with prefix' => ['my-nomadrelay.cache'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function reservedIdentifierProvider(): iterable
    {
        yield 'error middleware' => ['nomadrelay.error'];
        yield 'request identifier middleware' => ['nomadrelay.request-id'];
        yield 'kernel boot middleware' => ['nomadrelay.kernel-boot'];
        yield 'unknown reserved identifier' => ['nomadrelay.custom'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function builtInIdentifierProvider(): iterable
    {
        yield 'error middleware' => ['nomadrelay.error'];
        yield 'request identifier middleware' => ['nomadrelay.request-id'];
        yield 'kernel boot middleware' => ['nomadrelay.kernel-boot'];
        yield 'future built-in middleware' => ['nomadrelay.future'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nonReservedBuiltInIdentifierProvider(): iterable
    {
        yield 'external vendor' => ['acme.authentication'];
        yield 'similar vendor' => ['nomadrelay-tools.cache'];
        yield 'numeric vendor suffix' => ['nomadrelay2.cache'];
    }
}
