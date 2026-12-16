<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing;

use NomadRelay\Exception\Routing\InvalidRouteHandlerException;
use NomadRelay\Routing\AttributeRouteReader;
use NomadRelay\Tests\Fixtures\Attribute\Routing\InvalidRequestTypeFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\InvalidReturnTypeRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\MissingRequestParameterFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\MultipleParametersRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\NullableRequestRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\NullableReturnTypeRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\PrivateRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\ProtectedRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\ReferenceRequestRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\StaticRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\UnionRequestRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\UnionReturnTypeRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\UntypedRequestRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\UntypedReturnRouteFixture;
use NomadRelay\Tests\Fixtures\Attribute\Routing\VariadicRequestRouteFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(AttributeRouteReader::class)]
final class AttributeRouteReaderValidationTest extends TestCase
{
    /**
     * @param class-string $fixtureClass
     * @throws ReflectionException
     */
    #[DataProvider('invalidHandlerProvider')]
    public function testRejectsInvalidHandler(
        string $fixtureClass,
        string $reason,
    ): void {
        $target = new $fixtureClass();

        $this->expectException(InvalidRouteHandlerException::class);

        $this->expectExceptionMessageIs(sprintf(
            'Route handler "%s::endpoint" %s',
            $fixtureClass,
            $reason,
        ));

        iterator_to_array(
            AttributeRouteReader::read($target),
            false,
        );
    }

    /**
     * @return iterable<string, array{class-string, string}>
     */
    public static function invalidHandlerProvider(): iterable
    {
        yield 'private method' => [
            PrivateRouteFixture::class,
            'must be public.',
        ];

        yield 'protected method' => [
            ProtectedRouteFixture::class,
            'must be public.',
        ];

        yield 'static method' => [
            StaticRouteFixture::class,
            'must not be static.',
        ];

        yield 'missing request parameter' => [
            MissingRequestParameterFixture::class,
            'must declare exactly one parameter.',
        ];

        yield 'multiple parameters' => [
            MultipleParametersRouteFixture::class,
            'must declare exactly one parameter.',
        ];

        $invalidRequestTypeMessage = sprintf(
            'must declare a parameter of type %s.',
            Request::class,
        );

        yield 'invalid request type' => [
            InvalidRequestTypeFixture::class,
            $invalidRequestTypeMessage,
        ];

        yield 'nullable request' => [
            NullableRequestRouteFixture::class,
            $invalidRequestTypeMessage,
        ];

        yield 'untyped request' => [
            UntypedRequestRouteFixture::class,
            $invalidRequestTypeMessage,
        ];

        yield 'union request type' => [
            UnionRequestRouteFixture::class,
            $invalidRequestTypeMessage,
        ];

        yield 'request passed by reference' => [
            ReferenceRequestRouteFixture::class,
            'must not accept a parameter by reference.',
        ];

        yield 'variadic request' => [
            VariadicRequestRouteFixture::class,
            'must not accept a variadic parameter.',
        ];

        $invalidReturnTypeMessage = sprintf(
            'must return %s or a subclass.',
            Response::class,
        );

        yield 'invalid return type' => [
            InvalidReturnTypeRouteFixture::class,
            $invalidReturnTypeMessage,
        ];

        yield 'nullable return type' => [
            NullableReturnTypeRouteFixture::class,
            $invalidReturnTypeMessage,
        ];

        yield 'untyped return' => [
            UntypedReturnRouteFixture::class,
            $invalidReturnTypeMessage,
        ];

        yield 'union return type' => [
            UnionReturnTypeRouteFixture::class,
            $invalidReturnTypeMessage,
        ];
    }
}
