<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Contract\Generator\GenerationContextInterface;
use NomadRelay\Toolkit\Generator\File\GeneratedFile;
use NomadRelay\Toolkit\Generator\File\GeneratedFileWriter;
use NomadRelay\Toolkit\Generator\Validation\GenerationArgumentValidator;
use Twig\Environment;
use Twig\Error\Error;

/**
 * Provides shared infrastructure for Toolkit generators.
 *
 * Centralizes template rendering, generation argument
 * validation dependencies and batch file writing.
 *
 * Concrete generators orchestrate generation requests
 * and delegate file preparation to generation contexts.
 *
 * Template rendering and filesystem writes are encapsulated
 * to ensure consistent generation and dry-run behavior.
 *
 * @see GenerationContextInterface
 * @see GeneratedFile
 * @see GeneratedFileWriter
 */
abstract readonly class AbstractGenerator
{
    private GeneratedFileWriter $writer;

    /**
     * Initializes the shared generator dependencies.
     *
     * @param FileGenerator $fileGenerator Individual file generation service.
     * @param Environment $twig Template rendering environment.
     * @param GenerationArgumentValidator $validator Generation argument validator.
     */
    public function __construct(
        FileGenerator $fileGenerator,
        private Environment $twig,
        protected GenerationArgumentValidator $validator = new GenerationArgumentValidator(),
    ) {
        $this->writer = new GeneratedFileWriter($fileGenerator);
    }

    /**
     * Renders a generated file from its generation context.
     *
     * Resolves the destination, template and template variables
     * without performing filesystem writes.
     *
     * @param GenerationContextInterface $context File generation context.
     *
     * @return GeneratedFile Immutable representation of the rendered file.
     *
     * @throws Error If template rendering fails.
     */
    final protected function renderFile(
        GenerationContextInterface $context,
    ): GeneratedFile {
        return new GeneratedFile(
            path: $context->destination(),
            contents: $this->twig->render(
                $context->template(),
                $context->variables(),
            ),
        );
    }

    /**
     * Writes generated files unless preview mode is enabled.
     *
     * Dry-run mode skips filesystem writes and destination
     * availability checks.
     *
     * @param list<GeneratedFile> $files Files to generate.
     * @param bool $dryRun Whether generation is a preview.
     *
     * @throws FileGenerationException If file generation fails.
     */
    final protected function writeFiles(
        array $files,
        bool $dryRun,
    ): void {
        if ($dryRun) {
            return;
        }

        $this->writer->write($files);
    }
}
