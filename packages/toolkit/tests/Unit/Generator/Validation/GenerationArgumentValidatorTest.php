<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Validation;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\Validation\GenerationArgumentValidator;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;

/**
 * Tests argument validation shared by Toolkit generators.
 */
final class GenerationArgumentValidatorTest extends TestBase
{
    #[DoesNotPerformAssertions]
    #[DataProvider('validNameProvider')]
    public function testAcceptsValidControllerName(string $name): void
    {
        $validator = new GenerationArgumentValidator();

        $validator->validateControllerName($name);
    }

    #[DoesNotPerformAssertions]
    #[DataProvider('validNameProvider')]
    public function testAcceptsValidModuleName(string $name): void
    {
        $validator = new GenerationArgumentValidator();

        $validator->validateModuleName($name);
    }

    #[DoesNotPerformAssertions]
    #[DataProvider('validNamespaceProvider')]
    public function testAcceptsValidNamespace(string $namespace): void
    {
        $validator = new GenerationArgumentValidator();

        $validator->validateNamespace($namespace);
    }

    #[DoesNotPerformAssertions]
    #[DataProvider('validBaseDirectoryProvider')]
    public function testAcceptsValidBaseDirectory(string $directory): void
    {
        $validator = new GenerationArgumentValidator();

        $validator->validateBaseDirectory($directory);
    }

    #[DataProvider('reservedDeviceNameProvider')]
    public function testRejectsReservedControllerName(string $name): void
    {
        $validator = new GenerationArgumentValidator();

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $this->expectExceptionMessageIs(
            sprintf('Controller name "%s" is reserved.', $name),
        );

        $validator->validateControllerName($name);
    }

    #[DataProvider('reservedDeviceNameProvider')]
    public function testRejectsReservedModuleName(string $name): void
    {
        $validator = new GenerationArgumentValidator();

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $this->expectExceptionMessageIs(
            sprintf('Module name "%s" is reserved.', $name),
        );

        $validator->validateModuleName($name);
    }

    #[DataProvider('invalidNameProvider')]
    public function testRejectsInvalidControllerName(
        string $name,
        string $messageFormat,
    ): void {
        $validator = new GenerationArgumentValidator();

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $this->expectExceptionMessageIs(sprintf(
            $messageFormat,
            str_starts_with($messageFormat, 'Invalid')
                ? 'controller'
                : 'Controller',
        ));

        $validator->validateControllerName($name);
    }

    #[DataProvider('invalidNameProvider')]
    public function testRejectsInvalidModuleName(
        string $name,
        string $messageFormat,
    ): void {
        $validator = new GenerationArgumentValidator();

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $this->expectExceptionMessageIs(sprintf(
            $messageFormat,
            str_starts_with($messageFormat, 'Invalid')
                ? 'module'
                : 'Module',
        ));

        $validator->validateModuleName($name);
    }

    #[DataProvider('invalidNamespaceProvider')]
    public function testRejectsInvalidNamespace(
        string $namespace,
        string $expectedMessage,
    ): void {
        $validator = new GenerationArgumentValidator();

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $this->expectExceptionMessageIs($expectedMessage);

        $validator->validateNamespace($namespace);
    }

    #[DataProvider('invalidBaseDirectoryProvider')]
    public function testRejectsInvalidBaseDirectory(
        string $directory,
        string $expectedMessage,
    ): void {
        $validator = new GenerationArgumentValidator();

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $this->expectExceptionMessageIs($expectedMessage);

        $validator->validateBaseDirectory($directory);
    }

    /**
     * Provides invalid component names and expected message formats.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function invalidNameProvider(): iterable
    {
        yield 'empty name' => [
            '',
            '%s name must not be empty.',
        ];

        yield 'whitespace only' => [
            '   ',
            '%s name must not be empty.',
        ];

        yield 'lowercase first letter' => [
            'forecast',
            'Invalid %s name "forecast". Expected PascalCase.',
        ];

        yield 'leading digit' => [
            '2Forecast',
            '%s name must start with an uppercase ASCII letter.',
        ];

        $invalidCharactersMessage =
            '%s name must contain only ASCII letters and digits.';

        yield 'hyphen' => ['Weather-Forecast', $invalidCharactersMessage];
        yield 'underscore' => ['Weather_Forecast', $invalidCharactersMessage];
        yield 'embedded whitespace' => ['Weather Forecast', $invalidCharactersMessage];
        yield 'forward slash' => ['Weather/Forecast', $invalidCharactersMessage];
        yield 'backslash' => ['Weather\\Forecast', $invalidCharactersMessage];
        yield 'parent directory traversal' => ['../Forecast', $invalidCharactersMessage];
        yield 'null byte' => ["Weather\0Forecast", $invalidCharactersMessage];
        yield 'non-ASCII character' => ['Météo', $invalidCharactersMessage];
    }

    /**
     * Provides reserved Windows device names and case variations.
     *
     * @return iterable<string, array{string}>
     */
    public static function reservedDeviceNameProvider(): iterable
    {
        yield 'console' => ['CON'];
        yield 'printer' => ['PRN'];
        yield 'auxiliary device' => ['AUX'];
        yield 'null device' => ['NUL'];

        yield 'mixed case console' => ['Con'];
        yield 'mixed case printer' => ['Prn'];
        yield 'mixed case auxiliary' => ['Aux'];
        yield 'mixed case null' => ['Nul'];

        for ($number = 1; $number <= 9; $number++) {
            yield "serial port $number" => ["COM$number"];
            yield "parallel port $number" => ["LPT$number"];
        }
    }

    /**
     * Provides valid controller names, including names resembling
     * reserved Windows device names.
     *
     * @return iterable<string, array{string}>
     */
    public static function validNameProvider(): iterable
    {
        yield 'single uppercase letter' => ['A'];
        yield 'simple name' => ['Forecast'];
        yield 'multiple words' => ['WeatherForecast'];
        yield 'trailing digit' => ['Sensor2'];
        yield 'embedded digits' => ['Weather24Hours'];
        yield 'uppercase acronym' => ['API'];
        yield 'acronym with suffix' => ['APIClient'];
        yield 'reserved prefix CON' => ['Console'];
        yield 'reserved prefix AUX' => ['Auxiliary'];
        yield 'reserved prefix NUL' => ['NullHandler'];
        yield 'reserved prefix PRN' => ['Printer'];
        yield 'serial port outside reserved range' => ['COM10'];
        yield 'parallel port outside reserved range' => ['LPT10'];
        yield 'serial port zero' => ['COM0'];
        yield 'parallel port zero' => ['LPT0'];
    }

    /**
     * Provides invalid PHP namespaces and expected validation messages.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function invalidNamespaceProvider(): iterable
    {
        yield 'empty namespace' => [
            '',
            'Namespace must not be empty.',
        ];

        $emptySegmentMessage =
            'Namespace must not contain empty segments.';

        yield 'leading separator' => ['\\App', $emptySegmentMessage];
        yield 'trailing separator' => ['App\\', $emptySegmentMessage];
        yield 'empty segment' => ['App\\\\Modules', $emptySegmentMessage];

        $leadingDigitMessage =
            'Namespace segments must not start with a digit.';

        yield 'leading digit' => ['2App', $leadingDigitMessage];
        yield 'segment leading digit' => ['App\\2Modules', $leadingDigitMessage];

        $invalidCharactersMessage =
            'Namespace segments must contain only ASCII letters, digits and underscores.';

        yield 'forward slash' => ['App/Modules', $invalidCharactersMessage];
        yield 'whitespace' => ['App\\My Modules', $invalidCharactersMessage];
        yield 'hyphen' => ['App\\My-Modules', $invalidCharactersMessage];
        yield 'semicolon' => ['App;', $invalidCharactersMessage];
        yield 'trailing newline' => ["App\n", $invalidCharactersMessage];
        yield 'null byte' => ["App\0Modules", $invalidCharactersMessage];
    }

    /**
     * Provides valid PHP namespaces supported by Toolkit generators.
     *
     * @return iterable<string, array{string}>
     */
    public static function validNamespaceProvider(): iterable
    {
        yield 'single segment' => ['App'];
        yield 'multiple segments' => ['App\\Modules\\Community'];
        yield 'segment with digits' => ['Vendor\\Package2'];
        yield 'segment with underscore' => ['App\\Custom_Modules'];
        yield 'leading underscore' => ['_App\\Modules'];
        yield 'lowercase namespace' => ['app\\modules'];
        yield 'uppercase namespace' => ['API\\HTTP'];
        yield 'single letter' => ['A'];
        yield 'nested leading underscore' => ['App\\_Internal'];
        yield 'single underscore' => ['_'];
        yield 'underscore followed by digits' => ['App\\_123'];
        yield 'embedded digits' => ['App\\Version2Beta'];
    }

    /**
     * Provides invalid base directories and expected validation messages.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function invalidBaseDirectoryProvider(): iterable
    {
        $emptyMessage = 'The base directory must not be empty.';

        yield 'empty directory' => ['', $emptyMessage];
        yield 'whitespace only' => ['   ', $emptyMessage];
        yield 'tab only' => ["\t", $emptyMessage];

        yield 'null byte' => [
            "Modules\0Community",
            'The base directory must not contain null bytes.',
        ];

        $wrapperMessage = 'Stream wrappers are not supported.';

        yield 'PHP wrapper' => ['php://memory', $wrapperMessage];
        yield 'file wrapper' => ['file:///Modules', $wrapperMessage];
        yield 'FTP wrapper' => ['ftp://example.invalid/Modules', $wrapperMessage];
        yield 'HTTP wrapper' => ['http://example.invalid/Modules', $wrapperMessage];
        yield 'HTTPS wrapper' => ['https://example.invalid/Modules', $wrapperMessage];
        yield 'PHAR wrapper' => ['phar://archive/Modules', $wrapperMessage];
        yield 'ZIP wrapper' => ['zip://archive/Modules', $wrapperMessage];
        yield 'uppercase wrapper' => ['PHP://memory', $wrapperMessage];
    }

    /**
     * Provides valid filesystem paths across supported platforms.
     *
     * Directory existence is intentionally not required.
     *
     * @return iterable<string, array{string}>
     */
    public static function validBaseDirectoryProvider(): iterable
    {
        yield 'relative directory' => ['Modules'];
        yield 'nested relative directory' => ['src/Modules'];
        yield 'current directory' => ['.'];
        yield 'explicit relative directory' => ['./src/Modules'];
        yield 'parent relative directory' => ['../Modules'];

        yield 'Linux absolute path' => ['/var/www/app/Modules'];
        yield 'Linux root directory' => ['/'];
        yield 'Linux path with spaces' => ['/home/user/My Project/Modules'];

        yield 'Windows absolute path' => ['C:\\Projects\\Modules'];
        yield 'Windows forward slashes' => ['E:/Lab/Modules'];
        yield 'Windows root directory' => ['C:\\'];
        yield 'Windows path with spaces' => ['C:\\My Project\\Modules'];

        yield 'trailing separator' => ['src/Modules/'];
        yield 'directory with digits' => ['src/Modules2'];
        yield 'directory with hyphen' => ['src/my-modules'];
        yield 'directory with underscore' => ['src/my_modules'];
        yield 'Unicode directory' => ['src/Météo'];
    }
}
