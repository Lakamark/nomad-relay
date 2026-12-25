<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator\Validation;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;

/**
 * Validates arguments shared by Toolkit generators.
 *
 * Validation is independent of template rendering and
 * filesystem operations.
 */
final class GenerationArgumentValidator
{
    /**
     * Matches names containing only ASCII letters and digits.
     */
    private const string ALPHANUMERIC_PATTERN = '/\A[A-Za-z0-9]+\z/';

    /**
     * Matches names starting with a digit.
     */
    private const string LEADING_DIGIT_PATTERN = '/\A[0-9]/';

    /**
     * Matches names starting with a lowercase ASCII letter.
     */
    private const string LEADING_LOWERCASE_PATTERN = '/\A[a-z]/';

    /**
     * Matches reserved Windows device names regardless of case.
     *
     * Applied consistently across operating systems to preserve
     * filesystem portability.
     */
    private const string RESERVED_DEVICE_NAME_PATTERN =
        '/\A(?:CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])\z/i';

    /**
     * Matches namespace segments containing only ASCII letters,
     * digits and underscores.
     */
    private const string NAMESPACE_SEGMENT_PATTERN =
        '/\A[A-Za-z0-9_]+\z/';

    /**
     * Matches stream wrapper prefixes at the beginning of a path.
     *
     * Generation destinations must use local filesystem paths.
     */
    private const string STREAM_WRAPPER_PATTERN =
        '~\A[a-zA-Z0-9+.-]+://~';

    /**
     * Validates a controller name without its generated suffix.
     *
     * @param string $name Controller name.
     *
     * @throws InvalidGenerationArgumentException If the name is invalid.
     */
    public function validateControllerName(string $name): void
    {
        $this->validateName($name, 'Controller');
    }

    /**
     * Validates a module name without its generated suffix.
     *
     * @param string $name Module name.
     *
     * @throws InvalidGenerationArgumentException If the name is invalid.
     */
    public function validateModuleName(string $name): void
    {
        $this->validateName($name, 'Module');
    }

    /**
     * Validates a PHP namespace used for code generation.
     *
     * Each segment must contain only ASCII letters, digits
     * and underscores. Empty segments and leading digits
     * are rejected.
     *
     * @param string $namespace Namespace to validate.
     *
     * @throws InvalidGenerationArgumentException If the namespace
     *                                             is invalid.
     */
    public function validateNamespace(string $namespace): void
    {
        if (trim($namespace) === '') {
            throw new InvalidGenerationArgumentException(
                'Namespace must not be empty.',
            );
        }

        foreach (explode('\\', $namespace) as $segment) {
            if ($segment === '') {
                throw new InvalidGenerationArgumentException(
                    'Namespace must not contain empty segments.',
                );
            }

            if (preg_match(self::LEADING_DIGIT_PATTERN, $segment) === 1) {
                throw new InvalidGenerationArgumentException(
                    'Namespace segments must not start with a digit.',
                );
            }

            if (preg_match(self::NAMESPACE_SEGMENT_PATTERN, $segment) !== 1) {
                throw new InvalidGenerationArgumentException(
                    'Namespace segments must contain only ASCII letters, digits and underscores.',
                );
            }
        }
    }

    /**
     * Validates a base directory used for code generation.
     *
     * Rejects empty paths, null bytes and stream wrappers.
     * Directory existence and write permissions are intentionally
     * left to the filesystem layer.
     *
     * @param string $directory Base destination directory.
     *
     * @throws InvalidGenerationArgumentException If the directory
     *                                             is invalid.
     */
    public function validateBaseDirectory(string $directory): void
    {
        if (trim($directory) === '') {
            throw new InvalidGenerationArgumentException(
                'The base directory must not be empty.',
            );
        }

        if (str_contains($directory, "\0")) {
            throw new InvalidGenerationArgumentException(
                'The base directory must not contain null bytes.',
            );
        }

        if (preg_match(self::STREAM_WRAPPER_PATTERN, $directory) === 1) {
            throw new InvalidGenerationArgumentException(
                'Stream wrappers are not supported.',
            );
        }
    }

    /**
     * Validates a generated component name using shared naming rules.
     *
     * Names must start with an uppercase ASCII letter and contain
     * only ASCII letters and digits. Reserved Windows device names
     * are rejected to preserve filesystem portability.
     *
     * @param string $name Component name.
     * @param string $type Component type used in exception messages.
     *
     * @throws InvalidGenerationArgumentException If the name is invalid.
     */
    private function validateName(string $name, string $type): void
    {
        if (trim($name) === '') {
            throw new InvalidGenerationArgumentException(sprintf(
                '%s name must not be empty.',
                $type,
            ));
        }

        if (preg_match(self::ALPHANUMERIC_PATTERN, $name) !== 1) {
            throw new InvalidGenerationArgumentException(sprintf(
                '%s name must contain only ASCII letters and digits.',
                $type,
            ));
        }

        if (preg_match(self::RESERVED_DEVICE_NAME_PATTERN, $name) === 1) {
            throw new InvalidGenerationArgumentException(sprintf(
                '%s name "%s" is reserved.',
                $type,
                $name,
            ));
        }

        if (preg_match(self::LEADING_DIGIT_PATTERN, $name) === 1) {
            throw new InvalidGenerationArgumentException(sprintf(
                '%s name must start with an uppercase ASCII letter.',
                $type,
            ));
        }

        if (preg_match(self::LEADING_LOWERCASE_PATTERN, $name) === 1) {
            throw new InvalidGenerationArgumentException(sprintf(
                'Invalid %s name "%s". Expected PascalCase.',
                strtolower($type),
                $name,
            ));
        }
    }
}
