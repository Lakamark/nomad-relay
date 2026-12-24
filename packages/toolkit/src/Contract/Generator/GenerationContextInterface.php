<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Contract\Generator;

/**
 * Defines the contract for a file generation context.
 */
interface GenerationContextInterface
{
    /**
     * Returns the template used to generate the file.
     */
    public function template(): string;

    /**
     * Returns the destination path without performing
     * filesystem operations.
     */
    public function destination(): string;

    /**
     * Returns the variables supplied to the generation template.
     *
     * @return array<string, mixed>
     */
    public function variables(): array;
}
