<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Verifies that malformed environment files are rejected
 * through explicit application-level exceptions.
 *
 * Invalid files must never be silently ignored, even when
 * higher-priority configuration sources provide valid values.
 */
final class EnvironmentLoaderInvalidFileTest extends EnvironmentLoaderTestCase
{
    /**
     * Ensure malformed environment files are rejected with
     * an explicit exception identifying the affected file.
     */
    #[DataProvider('malformedEnvironmentFiles')]
    public function testRejectsMalformedEnvironmentFile(
        string $filename,
        string $contents,
    ): void {
        $this->writeEnvironmentFile($filename, $contents);

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentFileException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Invalid syntax in environment file "%s".',
                $filename
            )
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure a valid local environment file cannot conceal
     * a malformed default environment file.
     */
    public function testRejectsMalformedDefaultFileDespiteLocalOverride(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            'APP_NAME="Unclosed value'
        );

        $this->writeEnvironmentFile(
            '.env.local',
            'APP_NAME=NomadeHome'
        );

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentFileException::class);

        $this->expectExceptionMessageIs(
            'Invalid syntax in environment file ".env".'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure system variables cannot conceal malformed
     * environment file contents.
     */
    public function testRejectsMalformedFileDespiteSystemOverride(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            'APP_NAME="Unclosed value'
        );

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentFileException::class);

        $this->expectExceptionMessageIs(
            'Invalid syntax in environment file ".env".'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'APP_NAME' => 'NomadeHome',
            ],
        );
    }

    /**
     * Ensure a malformed local environment file is rejected
     * even when the default environment file is valid.
     */
    public function testRejectsMalformedLocalFileDespiteValidDefaultFile(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            'APP_NAME=NomadRelay'
        );

        $this->writeEnvironmentFile(
            '.env.local',
            'APP_NAME="Unclosed value'
        );

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentFileException::class);

        $this->expectExceptionMessageIs(
            'Invalid syntax in environment file ".env.local".'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Provide malformed dotenv syntax for both supported
     * runtime environment files.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function malformedEnvironmentFiles(): iterable
    {
        $cases = [
            'unclosed double quote' =>
                'APP_NAME="NomadeHome',

            'unclosed single quote' =>
                "APP_NAME='NomadeHome",

            'missing assignment operator' =>
                'APP_NAME',

            'missing variable name' =>
                '=NomadeHome',

            'invalid variable starting with a number' =>
                '123APP_NAME=NomadeHome',

            'invalid variable containing a hyphen' =>
                'APP-NAME=NomadeHome',

            'invalid variable containing spaces' =>
                'APP NAME=NomadeHome',

            'unquoted value containing spaces' =>
                'APP_NAME=Nomade Home',

            'whitespace before assignment operator' =>
                'APP_NAME =NomadeHome',

            'whitespace after assignment operator' =>
                'APP_NAME= NomadeHome',

            'invalid line after valid variable' =>
                "APP_ENV=local\nAPP_NAME=\"Unclosed",

            'invalid line before valid variable' =>
                "APP_NAME\nAPP_ENV=local",

            'invalid line after comments' =>
                "# Application settings\nAPP_NAME=\"Unclosed",

            'malformed Windows file' =>
                "APP_ENV=local\r\nAPP_NAME=\"Unclosed\r\n",

            'malformed Unix file' =>
                "APP_ENV=local\nAPP_NAME=\"Unclosed\n",
        ];

        foreach (['.env', '.env.local'] as $filename) {
            foreach ($cases as $description => $contents) {
                yield $filename . ' - ' . $description => [
                    $filename,
                    $contents,
                ];
            }
        }
    }
}
