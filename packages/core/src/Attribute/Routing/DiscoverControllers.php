<?php

declare(strict_types=1);

namespace NomadRelay\Attribute\Routing;

use Attribute;

/**
 * Enables automatic controller discovery for an HTTP module.
 *
 * Controllers are discovered from the conventional Controller
 * directory associated with the module class.
 *
 * This attribute acts as an explicit opt-in marker and
 * does not perform discovery or route registration itself.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class DiscoverControllers
{
}
