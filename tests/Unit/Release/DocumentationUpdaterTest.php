<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Release;

use NomadRelay\Monorepo\Release\DocumentationUpdater;
use NomadRelay\Monorepo\Release\ReleaseVersion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Exercise the public documentation rules with in-memory Core documents.
 */
final class DocumentationUpdaterTest extends TestCase
{
    /**
     * Publish only explicit markers and preserve the rest of the Markdown byte for byte.
     */
    #[DataProvider('documents')]
    public function testPublishesUnreleasedMarkers(
        string $current,
        string $target,
        string $file,
        string $before,
        string $expected,
    ): void {
        $updater = new DocumentationUpdater();
        $rules = $updater->replacements(
            'core',
            ReleaseVersion::fromString($current),
            ReleaseVersion::fromString($target),
        );

        $actual = $updater->update('packages/core/' . $file, $before, $rules[$file] ?? []);
        $this->assertSame($expected, $actual);
    }

    /**
     * Optional markers must not weaken the mandatory current-version check.
     */
    #[DataProvider('invalidReferences')]
    public function testRejectsInvalidCurrentReference(string $contents): void
    {
        $updater = new DocumentationUpdater();
        $rules = $updater->replacements(
            "core",
            ReleaseVersion::fromString("1.0.0"),
            ReleaseVersion::fromString("1.1.0"),
        );
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('docs/public-api.md');
        $updater->update('packages/core/docs/public-api.md', $contents, $rules['docs/public-api.md']);
    }

    /**
     * Cover both published Core formats, future features and marker-free releases.
     *
     * @return iterable<string, array{string, string, string, string, string}>
     */
    public static function documents(): iterable
    {
        $api = 'docs/public-api.md';
        $guide = 'docs/architecture/configuration.md';
        $history = "## Application configuration\n\nAvailable since `v0.1.0-alpha.6`.\n\n";
        $intro = "# Application configuration\n\nThese APIs are available starting with Core `v0.1.0-alpha.6`.\n\n";

        $versions = [
            ['0.1.0-alpha.6', '0.1.0-alpha.7'],
            ['0.1.0-alpha.7', '0.1.0-beta.1'],
            ['0.1.0-beta.1', '0.1.0-rc.12'],
            ['0.1.0-rc.12', '0.1.0'],
            ['1.2.9', '1.2.10'],
        ];

        foreach ($versions as [$current, $target]) {
            $old = "`v$current`. A branch name can move.\n\n";
            $new = "`v$target`. A branch name can move.\n\n";
            $title = $target === '0.1.0-alpha.7' ? 'Optional environment loading' : 'Additional settings';
            $section = $intro . "## Loading environment files\n\n";
            $tail = " Pass the project root containing the files.\n";

            yield "API heading for $target" => [
                $current, $target, $api,
                $old . $history . "### $title (unreleased)\n\nDetails.\n",
                $new . $history . "### $title\n\nAvailable since `v$target`.\n\nDetails.\n",
            ];
            yield "guide sentence for $target" => [
                $current, $target, $guide,
                $section . 'This feature is unreleased.' . $tail,
                $section . "This feature is available starting with Core `v$target`." . $tail,
            ];
            yield "published API stays unchanged for $target" => [
                $current, $target, $api, $old . $history, $new . $history,
            ];
            yield "published guide stays unchanged for $target" => [
                $current, $target, $guide, $intro, $intro,
            ];
        }

        $old = "`v1.0.0`. A branch name can move.\r\n";
        $new = "`v1.1.0`. A branch name can move.\r\n";
        $examples = "```md\r\n### Example (unreleased)\r\n```\r\n"
            . "~~~md\r\nThis feature is unreleased.\r\n~~~\r\n"
            . "See `(unreleased)` in the guide.\r\n";

        yield 'multiple headings with CRLF and no final newline' => [
            '1.0.0', '1.1.0', $api,
            $old . $examples . "### One (unreleased)\r\n\r\n### Two (unreleased)",
            $new . $examples . "### One\r\n\r\nAvailable since `v1.1.0`.\r\n\r\n"
            . "### Two\r\n\r\nAvailable since `v1.1.0`.",
        ];
        yield 'multiple guide markers outside fenced examples' => [
            '1.0.0', '1.1.0', $guide,
            $examples . "This feature is unreleased.\r\n\r\n## More\r\n\r\nThis feature is unreleased.",
            $examples . "This feature is available starting with Core `v1.1.0`.\r\n\r\n## More\r\n\r\n"
            . 'This feature is available starting with Core `v1.1.0`.',
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidReferences(): iterable
    {
        $marker = "### New API (unreleased)\n";
        yield 'missing' => [$marker];
        yield 'stale' => ["`v0.9.0`. A branch name can move.\n" . $marker];
        yield 'ambiguous' => [str_repeat("`v1.0.0`. A branch name can move.\n", 2) . $marker];
    }
}
