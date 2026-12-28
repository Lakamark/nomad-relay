<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Enforce a raw byte limit independently for each active environment file.
 * Padding stays in a comment to avoid triggering value expansion limits.
 */
final class EnvironmentLoaderFileSizeTest extends EnvironmentLoaderTestCase
{
    private const int LIMIT = 131072;

    /**
     * The final byte of an allowed file must reach the parser.
     */
    #[DataProvider('acceptedFiles')]
    public function testLoadsThroughLastAllowedByte(string $filename, int $bytes, string $prefix): void
    {
        $this->writeSizedFile($filename, $bytes, $prefix, 'APP_NAME=NomadeHome');

        $this->assertSame(
            ['APP_NAME' => 'NomadeHome'],
            (new EnvironmentLoader())->load($this->directory, [])
        );
    }

    /**
     * Include CRLF and multibyte characters in the raw byte count.
     *
     * @return iterable<string, array{string, int, string}>
     */
    public static function acceptedFiles(): iterable
    {
        foreach (['.env', '.env.local'] as $file) {
            yield $file . ' one byte below' => [$file, self::LIMIT - 1, '#'];
            yield $file . ' exact limit' => [$file, self::LIMIT, '#'];
            yield $file . ' exact limit CRLF' => [$file, self::LIMIT, "# comment\r\n#"];
            yield $file . ' exact limit UTF-8' => [$file, self::LIMIT, '# Québec'];
        }
    }

    /**
     * Reject excess bytes before parsing, validation or system overrides.
     * The exception must disclose only the filename and configured limit.
     */
    #[DataProvider('oversizedFiles')]
    public function testRejectsOversizedFile(
        string $filename,
        int $bytes,
        string $prefix,
        string $tail,
    ): void {
        $this->writeSizedFile($filename, $bytes, $prefix, $tail);

        try {
            (new EnvironmentLoader())->load($this->directory, ['APP_NAME' => 'System']);
            $this->fail('The loader accepted an oversized environment file.');
        } catch (InvalidEnvironmentFileException $exception) {
            $this->assertSame(
                sprintf('Environment file "%s" exceeds the maximum size of 131072 bytes.', $filename),
                $exception->getMessage()
            );
            $this->assertNull($exception->getPrevious());
        }
    }

    /**
     * Test raw size independently of syntax, line endings and character count.
     *
     * @return iterable<string, array{string, int, string, string}>
     */
    public static function oversizedFiles(): iterable
    {
        $over = self::LIMIT + 1;

        foreach (['.env', '.env.local'] as $file) {
            yield $file . ' one byte over' => [$file, $over, '#', 'APP_NAME=File'];
            yield $file . ' before CRLF normalization' => [$file, $over, "# x\r\n#", 'APP_NAME=File'];
            yield $file . ' bytes not characters' => [$file, $over, '# Québec', 'APP_NAME=File'];
            yield $file . ' before syntax validation' => [$file, $over, '#', 'APP_NAME="unterminated'];
            yield $file . ' one MiB of comments' => [$file, 1048576, '#', ''];
        }
    }

    /**
     * Both files may reach the limit in the same load.
     */
    public function testAppliesLimitIndependentlyToEachFile(): void
    {
        $this->writeSizedFile('.env', self::LIMIT, '#', 'APP_NAME=NomadeHome');
        $this->writeSizedFile('.env.local', self::LIMIT, '#', 'APP_LOCALE=fr_CA');

        $this->assertSame(
            ['APP_NAME' => 'NomadeHome', 'APP_LOCALE' => 'fr_CA'],
            (new EnvironmentLoader())->load($this->directory, [])
        );
    }

    /**
     * The example template is never an active environment source.
     */
    public function testIgnoresOversizedExampleFile(): void
    {
        $this->writeSizedFile('.env.example', self::LIMIT + 1, '#', 'APP_NAME=Example');

        $this->assertSame([], (new EnvironmentLoader())->load($this->directory, []));
    }

    /**
     * Pad a comment to place the last byte exactly at the specified boundary.
     */
    private function writeSizedFile(string $file, int $bytes, string $prefix, string $tail): void
    {
        $padding = $bytes - strlen($prefix) - strlen($tail) - 1;
        $contents = $prefix . str_repeat('x', $padding) . "\n" . $tail;

        $this->assertSame($bytes, strlen($contents));
        $this->writeEnvironmentFile($file, $contents);
    }
}
