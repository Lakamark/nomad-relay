<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Validate the original bytes before comments, whitespace or values can change.
 */
final class EnvironmentLoaderEncodingTest extends EnvironmentLoaderTestCase
{
    /**
     * Reject invalid bytes even if an explicit variable would replace the value.
     */
    #[DataProvider('invalidFiles')]
    public function testRejectsInvalidBytes(string $file, string $contents, string $reason): void
    {
        $this->writeEnvironmentFile($file, $contents);

        try {
            (new EnvironmentLoader())->load($this->directory, ['APP_NAME' => 'System']);
            $this->fail('Invalid file bytes were accepted.');
        } catch (InvalidEnvironmentFileException $exception) {
            $this->assertSame(sprintf($reason, $file), $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }
    }

    /**
     * Include invalid bytes in comments, keys and values of both files.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function invalidFiles(): iterable
    {
        $nul = 'Environment file "%s" contains a null byte.';
        $utf = 'Environment file "%s" contains invalid UTF-8.';

        foreach (['.env', '.env.local'] as $file) {
            foreach (["\0APP_NAME=x", "APP_NAME=x\0", "APP_NAME=a\0b", "# \0", "APP_\0NAME=x"] as $i => $line) {
                yield "$file NUL $i" => [$file, $line, $nul];
            }

            foreach (["\xff", "\x80", "\xc0\xaf", "\xe2\x82", "\xed\xa0\x80", "\xf4\x90\x80\x80"] as $i => $bytes) {
                yield "$file invalid sequence $i" => [$file, "APP_NAME=demo" . $bytes, $utf];
            }

            yield "$file comment" => [$file, "# \xff\nAPP_NAME=demo", $utf];
            yield "$file before syntax" => [$file, "APP_NAME=\"\xff", $utf];
            yield "$file size first" => [
                $file,
                str_repeat('#', 131072) . "\0",
                'Environment file "%s" exceeds the maximum size of 131072 bytes.',
            ];
        }
    }

    /**
     * Preserve valid UTF-8 bytes without Unicode normalization.
     */
    #[DataProvider('validValues')]
    public function testPreservesUtf8(string $value): void
    {
        $this->writeEnvironmentFile('.env', "APP_NAME=\"$value\"\r\n");
        $actual = (new EnvironmentLoader())->load($this->directory, []);
        $this->assertSame($value, $actual['APP_NAME']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validValues(): iterable
    {
        yield 'accented' => ['Québec'];
        yield 'combining' => ["e\u{0301}"];
        yield 'four bytes' => ["\u{1F3E0}"];
        yield 'literal replacement character' => ["\u{FFFD}"];
    }
}
