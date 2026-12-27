<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Release;

use NomadRelay\Monorepo\Release\ChangelogReader;
use NomadRelay\Monorepo\Release\Exception\InvalidChangelogException;
use NomadRelay\Monorepo\Release\ReleaseVersion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Verifies release version discovery from Markdown changelogs.
 *
 * All changelogs are supplied in memory to keep the tests
 * independent of the filesystem.
 */
final class ChangelogReaderTest extends TestCase
{
    private ChangelogReader $reader;

    /** Give every data set an independent reader. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->reader = new ChangelogReader();
    }

    /**
     * Ensure the latest published version can be identified
     * from supported changelog formats.
     */
    #[DataProvider('publishedChangelogs')]
    public function testReadsLatestPublishedVersion(
        string $contents,
        string $expected,
    ): void {
        $version = $this->reader->latestVersion($contents);

        $this->assertInstanceOf(ReleaseVersion::class, $version);
        $this->assertSame($expected, $version->value);
    }

    /**
     * Ensure a changelog without previous releases returns null.
     */
    #[DataProvider('unpublishedChangelogs')]
    public function testReturnsNullWhenNoReleaseExists(
        string $contents,
    ): void {
        $this->assertNull($this->reader->latestVersion($contents));
    }

    /**
     * Ensure supported Unreleased sections are detected regardless
     * of their contents or line endings.
     */
    #[DataProvider('changelogsWithUnreleasedSection')]
    public function testDetectsUnreleasedSection(string $contents): void
    {
        $this->assertTrue($this->reader->hasUnreleasedSection($contents));
    }

    /**
     * Ensure unrelated headings and textual mentions are not
     * interpreted as an Unreleased section.
     */
    #[DataProvider('changelogsWithoutUnreleasedSection')]
    public function testDoesNotDetectMissingUnreleasedSection(
        string $contents,
    ): void {
        $this->assertFalse($this->reader->hasUnreleasedSection($contents));
    }

    /**
     * Ensure malformed release versions are rejected with
     * an explicit error identifying the affected line.
     */
    #[DataProvider('invalidReleaseVersions')]
    public function testRejectsInvalidReleaseVersion(
        string $heading,
    ): void {
        $contents = "# Changelog\n\n## Unreleased\n\n{$heading}\n";

        $this->expectException(InvalidChangelogException::class);

        $this->expectExceptionMessageIs(
            'Invalid release version in changelog at line 5.'
        );

        $this->reader->latestVersion($contents);
    }

    /**
     * Ensure malformed or impossible publication dates
     * cannot be silently accepted.
     */
    #[DataProvider('invalidReleaseDates')]
    public function testRejectsInvalidReleaseDate(
        string $heading,
    ): void {
        $contents = "# Changelog\n\n## Unreleased\n\n{$heading}\n";

        $this->expectException(InvalidChangelogException::class);

        $this->expectExceptionMessageIs(
            'Invalid release date in changelog at line 5. Expected YYYY-MM-DD.'
        );

        $this->reader->latestVersion($contents);
    }

    /**
     * Ensure malformed release headings are rejected before
     * attempting to prepare a publication.
     */
    #[DataProvider('invalidReleaseHeadings')]
    public function testRejectsInvalidReleaseHeading(
        string $heading,
    ): void {
        $contents = "# Changelog\n\n## Unreleased\n\n{$heading}\n";

        $this->expectException(InvalidChangelogException::class);

        $this->expectExceptionMessageIs(
            'Invalid release heading in changelog at line 5.'
        );

        $this->reader->latestVersion($contents);
    }

    /**
     * Ensure duplicate release versions are rejected regardless
     * of their publication dates or positions in the changelog.
     *
     * The exception must identify both the duplicate declaration
     * and the original release heading.
     */
    #[DataProvider('duplicateReleaseVersions')]
    public function testRejectsDuplicateReleaseVersions(
        string $contents,
        string $version,
        int $firstLine,
        int $duplicateLine,
    ): void {
        $this->expectException(InvalidChangelogException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Duplicate release version "%s" at line %d. First declared at line %d.',
                $version,
                $duplicateLine,
                $firstLine
            )
        );

        $this->reader->latestVersion($contents);
    }

    /**
     * Ensure a malformed release cannot cause the reader
     * to silently select an older published version.
     */
    public function testDoesNotFallBackToAnOlderRelease(): void
    {
        $contents = <<<'MARKDOWN'
        # Changelog

        ## Unreleased

        ## v0.1.0-alpha.6 - 2026-12-27

        ## 0.1.0-alpha.5 - 2026-12-25
        MARKDOWN;

        $this->expectException(InvalidChangelogException::class);

        $this->expectExceptionMessageIs(
            'Invalid release version in changelog at line 5.'
        );

        $this->reader->latestVersion($contents);
    }

    /**
     * Ensure malformed historical releases are detected even
     * when the latest release is valid.
     */
    public function testRejectsMalformedHistoricalRelease(): void
    {
        $contents = <<<'MARKDOWN'
        # Changelog

        ## Unreleased

        ## 0.1.0-alpha.6 - 2026-12-27

        ## 0.1.0-alpha - 2026-12-25
        MARKDOWN;

        $this->expectException(InvalidChangelogException::class);

        $this->expectExceptionMessageIs(
            'Invalid release version in changelog at line 7.'
        );

        $this->reader->latestVersion($contents);
    }

    /**
     * Ensure Windows line endings preserve accurate line numbers.
     */
    public function testReportsInvalidHeadingWithWindowsLineEndings(): void
    {
        $contents = "# Changelog\r\n\r\n## Unreleased\r\n\r\n## 1.0\r\n";

        $this->expectException(InvalidChangelogException::class);

        $this->expectExceptionMessageIs(
            'Invalid release version in changelog at line 5.'
        );

        $this->reader->latestVersion($contents);
    }

    /**
     * Provide supported changelogs containing published releases.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function publishedChangelogs(): iterable
    {
        yield 'Core changelog with unreleased changes' => [
            <<<'MARKDOWN'
            # Changelog

            ## Unreleased

            ### Added

            - Introduce application configuration.

            ## 0.1.0-alpha.5 - 2026-12-25

            ### Added

            - Introduce application diagnostics.

            ## 0.1.0-alpha.4 - 2026-12-25
            MARKDOWN,
            '0.1.0-alpha.5',
        ];

        yield 'Toolkit changelog without release date' => [
            <<<'MARKDOWN'
            # Changelog

            ## Unreleased

            ## 0.1.0-alpha.1

            ### Added

            - Introduce module generation.
            MARKDOWN,
            '0.1.0-alpha.1',
        ];

        yield 'without unreleased section' => [
            <<<'MARKDOWN'
            # Changelog

            ## 1.0.0 - 2026-12-27

            ### Added

            - First stable release.
            MARKDOWN,
            '1.0.0',
        ];

        yield 'multiple stable versions' => [
            <<<'MARKDOWN'
            # Changelog

            ## 2.0.0 - 2026-12-27

            ## 1.1.0 - 2026-12-20

            ## 1.0.0 - 2026-12-10
            MARKDOWN,
            '2.0.0',
        ];

        yield 'beta release' => [
            <<<'MARKDOWN'
            # Changelog

            ## 1.0.0-beta.1 - 2026-12-27

            ## 1.0.0-alpha.9 - 2026-12-20
            MARKDOWN,
            '1.0.0-beta.1',
        ];

        yield 'release candidate' => [
            <<<'MARKDOWN'
            # Changelog

            ## 1.0.0-rc.1 - 2026-12-27

            ## 1.0.0-beta.5 - 2026-12-20
            MARKDOWN,
            '1.0.0-rc.1',
        ];

        yield 'multiple digit prerelease number' => [
            <<<'MARKDOWN'
            # Changelog

            ## 0.1.0-alpha.10

            ## 0.1.0-alpha.9
            MARKDOWN,
            '0.1.0-alpha.10',
        ];

        yield 'Windows line endings' => [
            "# Changelog\r\n\r\n## Unreleased\r\n\r\n## 1.2.3 - 2026-12-27\r\n",
            '1.2.3',
        ];

        yield 'Unix line endings' => [
            "# Changelog\n\n## Unreleased\n\n## 1.2.3 - 2026-12-27\n",
            '1.2.3',
        ];

        yield 'without final newline' => [
            "# Changelog\n\n## 1.2.3",
            '1.2.3',
        ];

        yield 'ignore versions mentioned in paragraphs' => [
            <<<'MARKDOWN'
            # Changelog

            ## Unreleased

            Prepare compatibility with version 3.0.0.

            ## 1.0.0 - 2026-12-27
            MARKDOWN,
            '1.0.0',
        ];

        yield 'ignore third level headings' => [
            <<<'MARKDOWN'
            # Changelog

            ## Unreleased

            ### 3.0.0

            ## 1.0.0 - 2026-12-27
            MARKDOWN,
            '1.0.0',
        ];

        yield 'valid leap year publication date' => [
            <<<'MARKDOWN'
    # Changelog

    ## 1.0.0 - 2024-02-29
    MARKDOWN,
            '1.0.0',
        ];

        yield 'ignore unrelated second level headings' => [
            <<<'MARKDOWN'
            # Changelog

            ## Introduction

            This document tracks application changes.

            ## Unreleased

            ## 1.0.0 - 2026-12-27
            MARKDOWN,
            '1.0.0',
        ];

        yield 'different versions with identical publication dates' => [
            <<<'MARKDOWN'
            # Changelog

            ## 0.1.0-alpha.5 - 2026-12-25

            ## 0.1.0-alpha.4 - 2026-12-25
            MARKDOWN,
            '0.1.0-alpha.5',
        ];

        yield 'different prerelease numbers' => [
            <<<'MARKDOWN'
            # Changelog

            ## 1.0.0-alpha.11

            ## 1.0.0-alpha.10

            ## 1.0.0-alpha.1
            MARKDOWN,
            '1.0.0-alpha.11',
        ];

        yield 'different channels with identical numeric versions' => [
            <<<'MARKDOWN'
            # Changelog

            ## 1.0.0

            ## 1.0.0-rc.1

            ## 1.0.0-beta.1

            ## 1.0.0-alpha.1
            MARKDOWN,
            '1.0.0',
        ];

        yield 'version repeated in release description' => [
            <<<'MARKDOWN'
            # Changelog

            ## 1.0.0

            ### Added

            - Introduce features for version 1.0.0.
            - Document the 1.0.0 installation procedure.
            MARKDOWN,
            '1.0.0',
        ];

        yield 'version repeated in a third level heading' => [
            <<<'MARKDOWN'
            # Changelog

            ## 1.0.0

            ### 1.0.0

            - Additional release information.
            MARKDOWN,
            '1.0.0',
        ];

        yield 'versions sharing a common prefix' => [
            <<<'MARKDOWN'
            # Changelog

            ## 1.0.10

            ## 1.0.1

            ## 1.0.0
            MARKDOWN,
            '1.0.10',
        ];
    }

    /**
     * Provide changelogs for packages awaiting their first release.
     *
     * @return iterable<string, array{string}>
     */
    public static function unpublishedChangelogs(): iterable
    {
        yield 'changelog title only' => [
            '# Changelog',
        ];

        yield 'empty unreleased section' => [
            <<<'MARKDOWN'
            # Changelog

            ## Unreleased
            MARKDOWN,
        ];

        yield 'unreleased changes only' => [
            <<<'MARKDOWN'
            # Changelog

            ## Unreleased

            ### Added

            - Initial application skeleton.
            MARKDOWN,
        ];
    }

    /**
     * Provide changelogs containing a supported Unreleased heading.
     *
     * @return iterable<string, array{string}>
     */
    public static function changelogsWithUnreleasedSection(): iterable
    {
        yield 'standalone heading' => [
            '## Unreleased',
        ];

        yield 'empty unreleased section' => [
            <<<'MARKDOWN'
        # Changelog

        ## Unreleased
        MARKDOWN,
        ];

        yield 'unreleased section with additions' => [
            <<<'MARKDOWN'
        # Changelog

        ## Unreleased

        ### Added

        - Introduce application configuration.
        MARKDOWN,
        ];

        yield 'unreleased section with multiple categories' => [
            <<<'MARKDOWN'
        # Changelog

        ## Unreleased

        ### Added

        - Introduce application configuration.

        ### Changed

        - Improve dependency injection.

        ### Fixed

        - Correct timezone validation.
        MARKDOWN,
        ];

        yield 'unreleased before published versions' => [
            <<<'MARKDOWN'
        # Changelog

        ## Unreleased

        ## 0.1.0-alpha.5 - 2026-12-25

        ## 0.1.0-alpha.4 - 2026-12-25
        MARKDOWN,
        ];

        yield 'unreleased before undated release' => [
            <<<'MARKDOWN'
        # Changelog

        ## Unreleased

        ## 0.1.0-alpha.1
        MARKDOWN,
        ];

        yield 'multiple spaces after heading marker' => [
            '##    Unreleased',
        ];

        yield 'trailing spaces' => [
            '## Unreleased   ',
        ];

        yield 'tab after heading marker' => [
            "##\tUnreleased",
        ];

        yield 'trailing tab' => [
            "## Unreleased\t",
        ];

        yield 'Windows line endings' => [
            "# Changelog\r\n\r\n## Unreleased\r\n\r\n## 1.0.0\r\n",
        ];

        yield 'Unix line endings' => [
            "# Changelog\n\n## Unreleased\n\n## 1.0.0\n",
        ];

        yield 'without final newline' => [
            "# Changelog\n\n## Unreleased",
        ];
    }

    /**
     * Provide changelogs without a supported Unreleased heading.
     *
     * @return iterable<string, array{string}>
     */
    public static function changelogsWithoutUnreleasedSection(): iterable
    {
        yield 'empty document' => [
            '',
        ];

        yield 'whitespace only' => [
            " \t\r\n ",
        ];

        yield 'changelog title only' => [
            '# Changelog',
        ];

        yield 'published releases only' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0 - 2026-12-27

        ## 0.1.0-alpha.5 - 2026-12-25
        MARKDOWN,
        ];

        yield 'first level heading' => [
            '# Unreleased',
        ];

        yield 'third level heading' => [
            '### Unreleased',
        ];

        yield 'fourth level heading' => [
            '#### Unreleased',
        ];

        yield 'missing heading marker' => [
            'Unreleased',
        ];

        yield 'missing separator' => [
            '##Unreleased',
        ];

        yield 'lowercase heading' => [
            '## unreleased',
        ];

        yield 'uppercase heading' => [
            '## UNRELEASED',
        ];

        yield 'mixed case heading' => [
            '## UnReleased',
        ];

        yield 'bracketed heading' => [
            '## [Unreleased]',
        ];

        yield 'additional heading text' => [
            '## Unreleased changes',
        ];

        yield 'heading with publication date' => [
            '## Unreleased - 2026-12-27',
        ];

        yield 'heading with version' => [
            '## Unreleased 1.0.0',
        ];

        yield 'heading with punctuation' => [
            '## Unreleased:',
        ];

        yield 'paragraph mentioning unreleased changes' => [
            'The Unreleased section contains upcoming changes.',
        ];

        yield 'inline Markdown heading' => [
            'Add changes under ## Unreleased before publishing.',
        ];

        yield 'list item containing heading' => [
            '- ## Unreleased',
        ];

        yield 'quoted heading' => [
            '> ## Unreleased',
        ];

        yield 'inline code' => [
            '`## Unreleased`',
        ];

        yield 'bold heading' => [
            '## **Unreleased**',
        ];

        yield 'indented code block' => [
            '    ## Unreleased',
        ];
    }

    /**
     * Provide release headings containing unsupported versions.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidReleaseVersions(): iterable
    {
        yield 'Git tag prefix' => [
            '## v1.0.0',
        ];

        yield 'uppercase Git tag prefix' => [
            '## V1.0.0',
        ];

        yield 'missing minor and patch' => [
            '## 1',
        ];

        yield 'missing patch' => [
            '## 1.0',
        ];

        yield 'missing minor' => [
            '## 1..0',
        ];

        yield 'additional numeric component' => [
            '## 1.0.0.1',
        ];

        yield 'leading zero in major' => [
            '## 01.0.0',
        ];

        yield 'leading zero in minor' => [
            '## 1.01.0',
        ];

        yield 'leading zero in patch' => [
            '## 1.0.01',
        ];

        yield 'missing prerelease number' => [
            '## 1.0.0-alpha',
        ];

        yield 'zero prerelease number' => [
            '## 1.0.0-alpha.0',
        ];

        yield 'negative prerelease number' => [
            '## 1.0.0-alpha.-1',
        ];

        yield 'leading zero in prerelease number' => [
            '## 1.0.0-alpha.01',
        ];

        yield 'unsupported prerelease channel' => [
            '## 1.0.0-preview.1',
        ];

        yield 'development channel' => [
            '## 1.0.0-dev.1',
        ];

        yield 'uppercase release channel' => [
            '## 1.0.0-ALPHA.1',
        ];

        yield 'missing prerelease separator' => [
            '## 1.0.0-beta1',
        ];

        yield 'unsupported build metadata' => [
            '## 1.0.0+build.42',
        ];

        yield 'invalid version with valid date' => [
            '## 1.0-alpha.1 - 2026-12-27',
        ];

        yield 'prefixed version with valid date' => [
            '## v0.1.0-alpha.6 - 2026-12-27',
        ];
    }

    /**
     * Provide malformed and impossible publication dates.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidReleaseDates(): iterable
    {
        yield 'invalid date text' => [
            '## 1.0.0 - invalid',
        ];

        yield 'missing day' => [
            '## 1.0.0 - 2026-12',
        ];

        yield 'missing month and day' => [
            '## 1.0.0 - 2026',
        ];

        yield 'incorrect date separators' => [
            '## 1.0.0 - 2026/12/27',
        ];

        yield 'reversed date format' => [
            '## 1.0.0 - 27-12-2026',
        ];

        yield 'single digit month' => [
            '## 1.0.0 - 2026-1-27',
        ];

        yield 'single digit day' => [
            '## 1.0.0 - 2026-12-7',
        ];

        yield 'zero month' => [
            '## 1.0.0 - 2026-00-15',
        ];

        yield 'month greater than twelve' => [
            '## 1.0.0 - 2026-13-01',
        ];

        yield 'zero day' => [
            '## 1.0.0 - 2026-12-00',
        ];

        yield 'day greater than thirty-one' => [
            '## 1.0.0 - 2026-12-32',
        ];

        yield 'invalid April date' => [
            '## 1.0.0 - 2026-04-31',
        ];

        yield 'invalid February date' => [
            '## 1.0.0 - 2026-02-30',
        ];

        yield 'February 29 in a non-leap year' => [
            '## 1.0.0 - 2026-02-29',
        ];

        yield 'date containing time' => [
            '## 1.0.0 - 2026-12-27T12:00:00',
        ];

        yield 'date containing timezone' => [
            '## 1.0.0 - 2026-12-27Z',
        ];
    }

    /**
     * Provide release headings that do not follow the supported
     * Markdown release heading structure.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidReleaseHeadings(): iterable
    {
        yield 'missing date separator' => [
            '## 1.0.0 2026-12-27',
        ];

        yield 'incorrect date separator' => [
            '## 1.0.0 : 2026-12-27',
        ];

        yield 'missing publication date' => [
            '## 1.0.0 -',
        ];

        yield 'missing space after date separator' => [
            '## 1.0.0 -2026-12-27',
        ];

        yield 'additional description' => [
            '## 1.0.0 First stable release',
        ];

        yield 'additional text after publication date' => [
            '## 1.0.0 - 2026-12-27 First release',
        ];

        yield 'bracketed version' => [
            '## [1.0.0] - 2026-12-27',
        ];

        yield 'bold version' => [
            '## **1.0.0** - 2026-12-27',
        ];

        yield 'multiple publication dates' => [
            '## 1.0.0 - 2026-12-27 - 2026-12-28',
        ];

        yield 'duplicate date separator' => [
            '## 1.0.0 - - 2026-12-27',
        ];
    }

    /**
     * Provide changelogs containing duplicate release versions
     * and the expected declaration line numbers.
     *
     * @return iterable<string, array{string, string, int, int}>
     */
    public static function duplicateReleaseVersions(): iterable
    {
        yield 'duplicate stable version' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0

        ## 1.0.0
        MARKDOWN,
            '1.0.0',
            3,
            5,
        ];

        yield 'duplicate alpha version' => [
            <<<'MARKDOWN'
        # Changelog

        ## Unreleased

        ## 0.1.0-alpha.6

        ## 0.1.0-alpha.6
        MARKDOWN,
            '0.1.0-alpha.6',
            5,
            7,
        ];

        yield 'duplicate beta version' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0-beta.2

        ## 1.0.0-beta.2
        MARKDOWN,
            '1.0.0-beta.2',
            3,
            5,
        ];

        yield 'duplicate release candidate' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0-rc.1

        ## 1.0.0-rc.1
        MARKDOWN,
            '1.0.0-rc.1',
            3,
            5,
        ];

        yield 'duplicate version with identical dates' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0 - 2026-12-27

        ## 1.0.0 - 2026-12-27
        MARKDOWN,
            '1.0.0',
            3,
            5,
        ];

        yield 'duplicate version with different dates' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0 - 2026-12-27

        ## 1.0.0 - 2026-12-20
        MARKDOWN,
            '1.0.0',
            3,
            5,
        ];

        yield 'dated version followed by undated duplicate' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0 - 2026-12-27

        ## 1.0.0
        MARKDOWN,
            '1.0.0',
            3,
            5,
        ];

        yield 'undated version followed by dated duplicate' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0

        ## 1.0.0 - 2026-12-27
        MARKDOWN,
            '1.0.0',
            3,
            5,
        ];

        yield 'non-consecutive duplicate' => [
            <<<'MARKDOWN'
        # Changelog

        ## Unreleased

        ## 0.1.0-alpha.6 - 2026-12-27

        ## 0.1.0-alpha.5 - 2026-12-25

        ## 0.1.0-alpha.6 - 2026-12-20
        MARKDOWN,
            '0.1.0-alpha.6',
            5,
            9,
        ];

        yield 'duplicate historical version' => [
            <<<'MARKDOWN'
        # Changelog

        ## 2.0.0

        ## 1.2.0

        ## 1.1.0

        ## 1.1.0

        ## 1.0.0
        MARKDOWN,
            '1.1.0',
            7,
            9,
        ];

        yield 'three identical versions report first duplicate' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0

        ## 1.0.0

        ## 1.0.0
        MARKDOWN,
            '1.0.0',
            3,
            5,
        ];

        yield 'duplicate after release descriptions' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0 - 2026-12-27

        ### Added

        - Introduce application configuration.

        ### Fixed

        - Correct timezone validation.

        ## 1.0.0 - 2026-12-20
        MARKDOWN,
            '1.0.0',
            3,
            13,
        ];

        yield 'duplicate with additional heading whitespace' => [
            <<<'MARKDOWN'
        # Changelog

        ## 1.0.0

        ##    1.0.0
        MARKDOWN,
            '1.0.0',
            3,
            5,
        ];

        yield 'duplicate with trailing whitespace' => [
            "# Changelog\n\n## 1.0.0\n\n## 1.0.0   \n",
            '1.0.0',
            3,
            5,
        ];

        yield 'duplicate with Windows line endings' => [
            "# Changelog\r\n\r\n## 1.0.0\r\n\r\n## 1.0.0\r\n",
            '1.0.0',
            3,
            5,
        ];

        yield 'duplicate with Unix line endings' => [
            "# Changelog\n\n## 1.0.0\n\n## 1.0.0\n",
            '1.0.0',
            3,
            5,
        ];

        yield 'duplicate without final newline' => [
            "# Changelog\n\n## 1.0.0\n\n## 1.0.0",
            '1.0.0',
            3,
            5,
        ];
    }

    /**
     * Report the first release that breaks descending version order.
     * Line numbers refer to the original Markdown document.
     */
    #[Group('release-order')]
    #[DataProvider('outOfOrderReleases')]
    public function testRejectsOutOfOrderReleases(
        string $previous,
        string $current,
    ): void {
        $contents = "# Changelog\n\n## 10.0.0\n\n## $previous\n\n## $current\n";
        $this->expectException(InvalidChangelogException::class);
        $this->expectExceptionMessageIs(
            sprintf(
                'Release version "%s" at line 7 must be older than "%s" at line 5.',
                $current,
                $previous
            )
        );

        $this->reader->latestVersion($contents);
    }

    /**
     * Ignore examples in fenced code blocks in both reader methods.
     */
    #[Group('markdown-fences')]
    #[DataProvider('fencedExamples')]
    public function testIgnoresFencedExamples(string $example): void
    {
        $contents = "# Changelog\n\n" . $example . "\n\n## 1.0.0\n";
        $this->assertFalse($this->reader->hasUnreleasedSection($contents));
        $this->assertSame('1.0.0', $this->reader->latestVersion($contents)?->value);
    }

    /** A real section after a closed example must remain visible. */
    #[Group('markdown-fences')]
    public function testResumesReadingAfterClosingFence(): void
    {
        $contents = "~~~md\r\n## 9.0.0\r\n~~~\r\n## Unreleased\r\n## 1.2.3";
        $this->assertTrue($this->reader->hasUnreleasedSection($contents));
        $this->assertSame('1.2.3', $this->reader->latestVersion($contents)?->value);
    }

    /** Ignored examples still count toward the original line numbers. */
    #[Group('markdown-fences')]
    public function testPreservesLineNumbersAfterFencedExamples(): void
    {
        $this->expectException(InvalidChangelogException::class);
        $this->expectExceptionMessageIs('Invalid release version in changelog at line 6.');

        $this->reader->latestVersion("# Changelog\n~~~\n## v9.0.0\n~~~\n\n## v1.0.0");
    }

    /** An unclosed example consumes the remainder of the document. */
    #[Group('markdown-fences')]
    public function testIgnoresUnclosedFenceUntilEndOfDocument(): void
    {
        $contents = "# Changelog\n\n~~~md\n## Unreleased\n## 2.0.0";
        $this->assertFalse($this->reader->hasUnreleasedSection($contents));
        $this->assertNull($this->reader->latestVersion($contents));
    }

    /**
     * Provide adjacent versions in ascending order inside older history.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function outOfOrderReleases(): iterable
    {
        yield 'major' => ['1.9.9', '2.0.0'];
        yield 'minor' => ['1.9.0', '1.10.0'];
        yield 'patch' => ['1.0.9', '1.0.10'];
        yield 'alpha number' => ['1.0.0-alpha.9', '1.0.0-alpha.10'];
        yield 'beta after alpha' => ['1.0.0-alpha.9', '1.0.0-beta.1'];
        yield 'candidate after beta' => ['1.0.0-beta.9', '1.0.0-rc.1'];
        yield 'stable after candidate' => ['1.0.0-rc.9', '1.0.0'];
        yield 'next patch alpha' => ['1.0.0', '1.0.1-alpha.1'];
    }

    /**
     * Provide fenced Markdown containing headings that resemble releases.
     *
     * @return iterable<string, array{string}>
     */
    public static function fencedExamples(): iterable
    {
        $body = "## Unreleased\n## 9.0.0";
        yield 'backticks' => ["```\n$body\n```"];
        yield 'language hint' => ["```markdown\n$body\n```"];
        yield 'tildes' => ["~~~\n$body\n~~~"];
        yield 'indented fence' => ["   ~~~md\n$body\n   ~~~"];
        yield 'longer closing fence' => ["~~~\n$body\n~~~~"];
        yield 'shorter inner fence' => ["````\n```\n$body\n````"];
        yield 'different inner marker' => ["~~~\n```\n$body\n~~~"];
        yield 'invalid version example' => ["~~~\n## v1.0.0\n~~~"];
        yield 'duplicate example' => ["~~~\n## 1.0.0\n~~~"];
        yield 'impossible date example' => ["~~~\n## 1.0.0 - 2026-02-30\n~~~"];
    }
}
