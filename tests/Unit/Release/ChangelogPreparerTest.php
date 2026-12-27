<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Release;

use DateTimeImmutable;
use NomadRelay\Monorepo\Release\ChangelogPreparer;
use NomadRelay\Monorepo\Release\Exception\InvalidChangelogException;
use NomadRelay\Monorepo\Release\ReleaseVersion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verify in-memory release preparation for the monorepo changelog format.
 *
 * A successful preparation replaces exactly one Unreleased heading.
 * The date is supplied by the caller and all other bytes are preserved.
 */
final class ChangelogPreparerTest extends TestCase
{
    private ChangelogPreparer $preparer;

    /** Create a fresh preparer for each scenario. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->preparer = new ChangelogPreparer();
    }

    /** Compare the complete document, including whitespace and final newline. */
    #[DataProvider('validChangelogs')]
    public function testPreparesRelease(
        string $contents,
        string $target,
        string $date,
        string $expected,
    ): void {
        $actual = $this->preparer->prepare(
            contents: $contents,
            version: ReleaseVersion::fromString($target),
            date: new DateTimeImmutable($date),
        );

        $this->assertSame($expected, $actual);
    }

    /** Explain why the pending section cannot be published. */
    #[DataProvider('invalidSections')]
    public function testRejectsInvalidUnreleasedSection(string $contents, string $message): void
    {
        $this->assertPreparationRejected($contents, '2.0.0', $message);
    }

    /** Report an existing target separately from a downgrade. */
    #[DataProvider('invalidTargets')]
    public function testRejectsInvalidTarget(string $target, string $message): void
    {
        $contents = <<<'MD'
        # Changelog

        ## Unreleased

        - Add settings.

        ## 1.0.0-beta.2 - 2026-12-24

        ## 1.0.0-alpha.9 - 2026-12-22

        ## 0.9.0
        MD;

        $this->assertPreparationRejected($contents, $target, $message);
    }

    /** Validate the original document before inserting the release title. */
    #[DataProvider('invalidHistories')]
    public function testPreservesReaderDiagnostics(string $history, string $message): void
    {
        $contents = "# Changelog\n\n## Unreleased\n\n- Add settings.\n\n" . $history;
        $this->assertPreparationRejected($contents, '2.0.0', $message);
    }

    /** Require the exact exception class contract and a useful diagnostic. */
    private function assertPreparationRejected(string $contents, string $target, string $message): void
    {
        $version = ReleaseVersion::fromString($target);
        $date = new DateTimeImmutable('2026-12-27');

        $this->expectException(InvalidChangelogException::class);
        $this->expectExceptionMessageIs($message);

        $this->preparer->prepare(contents: $contents, version: $version, date: $date);
    }

    /**
     * Cover first releases, channel transitions and byte preservation.
     *
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function validChangelogs(): iterable
    {
        $date = '2026-12-27';
        $core = "\n\n### Added\n\n- Add configuration.\n\n## 0.1.0-alpha.5 - 2026-12-25\n";
        yield 'Core alpha upgrade' => [
            "# Changelog\n\n## Unreleased" . $core,
            '0.1.0-alpha.6',
            $date,
            "# Changelog\n\n## 0.1.0-alpha.6 - 2026-12-27" . $core,
        ];

        yield 'first release without final newline' => [
            "# Changelog\n\n## Unreleased\n\n- Initial release.",
            '0.1.0-alpha.1',
            $date,
            "# Changelog\n\n## 0.1.0-alpha.1 - 2026-12-27\n\n- Initial release.",
        ];

        yield 'Windows line endings and undated history' => [
            "# Changelog\r\n\r\n## Unreleased\r\n\r\n- Update.\r\n\r\n## 1.0.0\r\n",
            '1.0.1',
            $date,
            "# Changelog\r\n\r\n## 1.0.1 - 2026-12-27\r\n\r\n- Update.\r\n\r\n## 1.0.0\r\n",
        ];

        yield 'preserve mixed line endings and trailing spaces' => [
            "# Changelog\r\n## Unreleased\n\n- Québec  \r\n\n## 1.0.0\n",
            '1.1.0',
            $date,
            "# Changelog\r\n## 1.1.0 - 2026-12-27\n\n- Québec  \r\n\n## 1.0.0\n",
        ];

        yield 'use caller calendar date including leap day' => [
            "## Unreleased\n- Add support.\n",
            '1.0.0',
            '2028-02-29T23:45:00-05:00',
            "## 1.0.0 - 2028-02-29\n- Add support.\n",
        ];

        yield 'normalize only the heading spacing' => [
            "##\tUnreleased  \n\n- Fix.\n",
            '1.0.0-rc.1',
            $date,
            "## 1.0.0-rc.1 - 2026-12-27\n\n- Fix.\n",
        ];

        $intro = "# Changelog\n\n~~~md\n## Unreleased\n## 9.0.0\n~~~\n\n";
        $body = "\n\n- Explain ## Unreleased.\n\n### Fixed\n\n- Fix a bug.\n";
        yield 'ignore earlier fenced headings and preserve inline mentions' => [
            $intro . '## Unreleased' . $body,
            '1.0.0',
            $date,
            $intro . '## 1.0.0 - 2026-12-27' . $body,
        ];

        $example = "\n- Example follows.\n\n```md\n## Unreleased\n## 1.0.0\n```\n";
        yield 'preserve fenced example inside release notes' => [
            '## Unreleased' . $example,
            '1.0.0',
            $date,
            '## 1.0.0 - 2026-12-27' . $example,
        ];

        foreach (
            [
            '0.1.0-alpha.9' => '0.1.0-alpha.10',
            '1.0.0-alpha.9' => '1.0.0-beta.1',
            '1.0.0-beta.4' => '1.0.0-rc.1',
            '1.0.0-rc.2' => '1.0.0',
            '1.0.0' => '1.0.1-alpha.1',
            ] as $previous => $target
        ) {
            $notes = "\n\n- Change.\n\n## $previous - 2026-12-27\n\n- Previous release.\n";
            yield "$previous to $target" => [
                '## Unreleased' . $notes,
                $target,
                $date,
                "## $target - 2026-12-27" . $notes,
            ];
        }
    }

    /**
     * Require one pending section before published history.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function invalidSections(): iterable
    {
        $missing = 'Missing Unreleased section in changelog.';
        $empty = 'Empty Unreleased section in changelog at line 3.';

        yield 'empty document' => ['', $missing];
        yield 'published history only' => ["# Changelog\n\n## 1.0.0\n", $missing];
        yield 'wrong case' => ["## unreleased\n- Change.", $missing];
        yield 'subheading only' => ["### Unreleased\n- Change.", $missing];
        yield 'fenced example only' => ["~~~md\n## Unreleased\n- Change.\n~~~", $missing];
        yield 'empty at end of file' => ["# Changelog\n\n## Unreleased", $empty];
        yield 'whitespace only' => ["# Changelog\r\n\r\n## Unreleased\r\n \t\r\n", $empty];
        yield 'old notes are not pending changes' => [
            "# Changelog\n\n## Unreleased\n\n## 1.0.0\n- Old notes.",
            $empty,
        ];
        yield 'empty categories' => [
            "# Changelog\n\n## Unreleased\n\n### Added\n\n### Fixed\n",
            $empty,
        ];
        yield 'unrelated section does not supply changes' => [
            "# Changelog\n\n## Unreleased\n\n## Credits\n\nThanks!",
            $empty,
        ];
        yield 'second pending section' => [
            "# Changelog\n\n## Unreleased\n- A\n\n## Unreleased\n- B",
            'Duplicate Unreleased section at line 6. First declared at line 3.',
        ];
        yield 'pending section below a publication' => [
            "# Changelog\n\n## 1.0.0\n\n## Unreleased\n- Change.",
            'Unreleased section at line 5 must precede the first release at line 3.',
        ];
    }

    /**
     * Cover equality, historical duplicates and unpublished older targets.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function invalidTargets(): iterable
    {
        yield 'same as latest' => [
            '1.0.0-beta.2',
            'Release version "1.0.0-beta.2" already exists in changelog at line 7.',
        ];
        yield 'historical prerelease' => [
            '1.0.0-alpha.9',
            'Release version "1.0.0-alpha.9" already exists in changelog at line 9.',
        ];
        yield 'historical stable release' => [
            '0.9.0',
            'Release version "0.9.0" already exists in changelog at line 11.',
        ];

        foreach (['0.8.0', '1.0.0-alpha.10', '1.0.0-beta.1'] as $target) {
            yield "downgrade to $target" => [
                $target,
                sprintf('Target version "%s" must be newer than "1.0.0-beta.2".', $target),
            ];
        }
    }

    /**
     * Preserve the reader's messages and original line numbers.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function invalidHistories(): iterable
    {
        yield 'malformed version' => [
            '## v1.0.0',
            'Invalid release version in changelog at line 7.',
        ];
        yield 'impossible date' => [
            '## 1.0.0 - 2026-02-30',
            'Invalid release date in changelog at line 7. Expected YYYY-MM-DD.',
        ];
        yield 'malformed heading' => [
            '## 1.0.0 -',
            'Invalid release heading in changelog at line 7.',
        ];
        yield 'duplicate historical version' => [
            "## 1.0.0\n\n## 1.0.0",
            'Duplicate release version "1.0.0" at line 9. First declared at line 7.',
        ];
        yield 'incorrect order' => [
            "## 1.0.0\n\n## 1.1.0",
            'Release version "1.1.0" at line 9 must be older than "1.0.0" at line 7.',
        ];
    }
}
