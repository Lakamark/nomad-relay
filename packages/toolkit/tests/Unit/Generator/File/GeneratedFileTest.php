<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\File;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\File\GeneratedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class GeneratedFileTest extends TestCase
{
    public function testPreservesPathAndContents(): void
    {
        $file = new GeneratedFile(
            path: 'src/Modules/Weather/WeatherModule.php',
            contents: '<?php echo "Weather";',
        );

        $this->assertSame(
            'src/Modules/Weather/WeatherModule.php',
            $file->path,
        );

        $this->assertSame(
            '<?php echo "Weather";',
            $file->contents,
        );
    }

    public function testAcceptsEmptyContents(): void
    {
        $file = new GeneratedFile(
            path: 'example.txt',
            contents: '',
        );

        $this->assertSame('', $file->contents);
    }

    public function testPreservesMultilineContents(): void
    {
        $contents = "<?php\n\ndeclare(strict_types=1);\n";

        $file = new GeneratedFile(
            path: 'Example.php',
            contents: $contents,
        );

        $this->assertSame($contents, $file->contents);
    }

    public function testIsFinalAndReadonly(): void
    {
        $reflection = new ReflectionClass(GeneratedFile::class);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isReadOnly());
    }

    #[DataProvider('invalidPathProvider')]
    public function testRejectsInvalidPaths(string $path): void
    {
        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        new GeneratedFile(
            path: $path,
            contents: 'Example',
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPathProvider(): iterable
    {
        yield 'Empty path' => [''];
        yield 'Whitespace only' => ['   '];
        yield 'Tab only' => ["\t"];
        yield 'Newline only' => ["\n"];
        yield 'Null byte' => ["file\0.php"];
    }
}
