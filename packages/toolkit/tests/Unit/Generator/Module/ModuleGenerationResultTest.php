<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Module;

use Countable;
use IteratorAggregate;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\File\GeneratedFile;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

final class ModuleGenerationResultTest extends TestCase
{
    public function testPreservesGeneratedFiles(): void
    {
        $files = $this->createFiles();

        $result = new ModuleGenerationResult(
            files: $files,
        );

        $this->assertSame($files, $result->files);
    }

    public function testDefaultsToNormalGeneration(): void
    {
        $result = new ModuleGenerationResult(
            files: $this->createFiles(),
        );

        $this->assertFalse($result->dryRun);
    }

    public function testSupportsDryRunMode(): void
    {
        $result = new ModuleGenerationResult(
            files: $this->createFiles(),
            dryRun: true,
        );

        $this->assertTrue($result->dryRun);
    }

    public function testReturnsGeneratedPathsInOriginalOrder(): void
    {
        $result = new ModuleGenerationResult(
            files: $this->createFiles(),
        );

        $this->assertSame(
            [
                'src/Modules/Weather/WeatherModule.php',
                'tests/Unit/Modules/Weather/WeatherModuleTest.php',
            ],
            $result->paths(),
        );
    }

    public function testImplementsCountable(): void
    {
        $result = new ModuleGenerationResult(
            files: $this->createFiles(),
        );

        $this->assertInstanceOf(Countable::class, $result);
        $this->assertCount(2, $result);
        $this->assertSame(2, $result->count());
    }

    public function testSupportsIteration(): void
    {
        $files = $this->createFiles();

        $result = new ModuleGenerationResult(
            files: $files,
        );

        $this->assertInstanceOf(
            IteratorAggregate::class,
            $result,
        );

        $this->assertSame(
            $files,
            iterator_to_array($result),
        );
    }

    public function testSupportsRepeatedIteration(): void
    {
        $files = $this->createFiles();

        $result = new ModuleGenerationResult(
            files: $files,
        );

        $this->assertSame($files, iterator_to_array($result));
        $this->assertSame($files, iterator_to_array($result));
    }

    public function testAcceptsSingleGeneratedFile(): void
    {
        $file = new GeneratedFile(
            path: 'Example.php',
            contents: '<?php',
        );

        $result = new ModuleGenerationResult(
            files: [$file],
        );

        $this->assertCount(1, $result);
        $this->assertSame([$file], $result->files);
        $this->assertSame(['Example.php'], $result->paths());
    }

    public function testRejectsEmptyFileCollection(): void
    {
        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        new ModuleGenerationResult(
            files: [],
        );
    }

    public function testRejectsDuplicatePaths(): void
    {
        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        new ModuleGenerationResult(
            files: [
                new GeneratedFile(
                    path: 'Example.php',
                    contents: 'First contents',
                ),
                new GeneratedFile(
                    path: 'Example.php',
                    contents: 'Second contents',
                ),
            ],
        );
    }

    public function testRejectsDuplicateFileInstances(): void
    {
        $file = new GeneratedFile(
            path: 'Example.php',
            contents: '<?php',
        );

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        new ModuleGenerationResult(
            files: [$file, $file],
        );
    }

    #[DataProvider('invalidFileProvider')]
    public function testRejectsInvalidFileTypes(mixed $invalidFile): void
    {
        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        new ModuleGenerationResult(
            files: [
                new GeneratedFile(
                    path: 'Example.php',
                    contents: '<?php',
                ),
                $invalidFile,
            ],
        );
    }

    public function testIsFinalAndReadonly(): void
    {
        $reflection = new ReflectionClass(
            ModuleGenerationResult::class,
        );

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isReadOnly());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidFileProvider(): iterable
    {
        yield 'Null' => [null];
        yield 'String' => ['Example.php'];
        yield 'Integer' => [42];
        yield 'Boolean' => [false];
        yield 'Array' => [[]];
        yield 'Unrelated object' => [new stdClass()];
    }

    /**
     * @return list<GeneratedFile>
     */
    private function createFiles(): array
    {
        return [
            new GeneratedFile(
                path: 'src/Modules/Weather/WeatherModule.php',
                contents: 'Generated module',
            ),
            new GeneratedFile(
                path: 'tests/Unit/Modules/Weather/WeatherModuleTest.php',
                contents: 'Generated test',
            ),
        ];
    }
}
