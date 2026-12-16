<?php

declare(strict_types=1);

namespace NomadRelay\Attribute\Routing;

use Attribute;

/**
 * Declares an HTTP route on a module method.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Route
{
    /**
     * @param string $name Unique route name.
     * @param string $path URL path matched by the route.
     * @param list<string> $methods HTTP methods accepted by the route.
     */
    public function __construct(
        public string $name,
        public string $path,
        public array $methods,
    ) {
    }
}
