<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Diagnostic;

use Generator;
use LogicException;
use NomadRelay\Routing\Diagnostic\RouteConflictScanner;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(RouteConflictScanner::class)]
final class RouteConflictScannerTest extends TestBase
{
    /**
     * Verifies that filtering restricts the reported conflict type.
     */
    #[DataProvider('conflictTypeProvider')]
    public function testFiltersConflictsByType(
        RouteConflictType $type,
    ): void {
        $definitions = [
            $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/weather',
                body: '',
            ),
            $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/weather',
                body: '',
            ),
        ];

        $conflicts = iterator_to_array(
            RouteConflictScanner::scan($definitions, $type),
            false,
        );

        $this->assertCount(1, $conflicts);
        $this->assertSame($type, $conflicts[0]->type);
        $this->assertSame($definitions[0], $conflicts[0]->first);
        $this->assertSame($definitions[1], $conflicts[0]->second);
    }

    /**
     * Provides supported route conflict categories.
     *
     * @return iterable<string, array{RouteConflictType}>
     */
    public static function conflictTypeProvider(): iterable
    {
        yield 'duplicate route name' => [
            RouteConflictType::DuplicateName,
        ];

        yield 'overlapping HTTP methods' => [
            RouteConflictType::MethodOverlap,
        ];
    }

    /**
     * Verifies that creating a scanner does not immediately
     * consume the supplied route definitions.
     */
    public function testDefersRouteConsumptionUntilIteration(): void
    {
        $definitions = static function (): Generator {
            yield throw new LogicException('Route consumption started.');
        };

        $scanner = RouteConflictScanner::scan($definitions());

        $this->assertInstanceOf(Generator::class, $scanner);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('Route consumption started.');

        iterator_to_array($scanner, false);
    }

    /**
     * Verifies that consumers can stop after the first conflict
     * without consuming subsequent route definitions.
     */
    public function testAllowsStoppingAfterFirstConflict(): void
    {
        $definitions = function (): Generator {
            yield $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/weather',
                body: '',
            );

            yield $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/forecast',
                body: '',
            );

            throw new LogicException('Unexpected route consumption.');
        };

        $scanner = RouteConflictScanner::scan($definitions());

        foreach ($scanner as $conflict) {
            $this->assertSame(
                RouteConflictType::DuplicateName,
                $conflict->type,
            );

            return;
        }

        $this->fail('Expected a duplicate route name conflict.');
    }
}
