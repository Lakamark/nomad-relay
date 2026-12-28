<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Release;

use DateTimeImmutable;
use NomadRelay\Monorepo\Release\ReleasePreparer;
use NomadRelay\Monorepo\Release\ReleaseVersion;
use NomadRelay\Monorepo\Tests\Support\Composer\ComposerCommandTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;

/** Exercise the real Composer entry point against disposable package files. */
final class ReleasePreparerTest extends ComposerCommandTestCase
{
    private Filesystem $files;
    private string $root;
    private string $core;
    private const string COMMAND = 'release:prepare core 0.1.0-alpha.6';
    private const string OLD = '0.1.0-alpha.5';

    /** Build a miniature monorepo without an installed root autoloader. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->files = new Filesystem();
        $this->root = sys_get_temp_dir() . '/release-' . bin2hex(random_bytes(8));
        $this->core = $this->root . '/packages/core/';
        $source = dirname(__DIR__, 3);
        $this->files->copy($source . '/composer.json', $this->root . '/composer.json');
        $this->files->mirror($source . '/scripts/release', $this->root . '/scripts/release');
        $install = 'composer require lakamark/nomad-relay-core:' . self::OLD;
        foreach (
            [
            'CHANGELOG.md' => "## Unreleased\r\n\r\n- Add settings.\r\n\r\n## " . self::OLD,
            'README.md' => $install,
            'docs/getting-started.md' => $install,
            'docs/troubleshooting.md' => "  `$install`.",
            'docs/installation.md' => "$install\nCheck that Composer lists `v0.1.0-alpha.5`.",
            'docs/public-api.md' => "`v0.1.0-alpha.5`. A branch name can move.\n## Application configuration (unreleased)\n"
                . "\nAvailable since `v0.1.0-alpha.5`.\n",
                'docs/architecture/configuration.md' => "# Application configuration (unreleased)\r\n\r\nGuide.\r\n",
                'docs/architecture/application-bridge.md' => "# Application bridge\r\n\r\nThis feature is unreleased.\r\n",
            ] as $path => $contents
        ) {
            $this->files->dumpFile($this->core . $path, $contents);
        }
    }

    /** Remove only the disposable workspace. */
    protected function tearDown(): void
    {
        $this->files->remove($this->root);
        parent::tearDown();
    }

    /** A preview and a write must agree, including CRLF and historic references. */
    public function testComposerPreviewAndApply(): void
    {
        $arguments = self::COMMAND . ' -- --date=2026-12-27';
        $before = $this->snapshot();
        $preview = $this->runComposer($this->root, $arguments . ' --dry-run');
        $this->assertStringContainsString('8 files would change', $preview);
        $this->assertSame($before, $this->snapshot());

        $this->runComposer($this->root, $arguments);
        $this->assertStringEqualsFile(
            $this->core . 'CHANGELOG.md',
            "## 0.1.0-alpha.6 - 2026-12-27\r\n\r\n- Add settings.\r\n\r\n## " . self::OLD
        );
        $this->assertStringEqualsFile(
            $this->core . 'docs/architecture/application-bridge.md',
            "# Application bridge\r\n\r\n"
            . "This feature is available starting with Core `v0.1.0-alpha.6`.\r\n"
        );

        $this->assertStringEqualsFile(
            $this->core . 'docs/architecture/configuration.md',
            "# Application configuration\r\n\r\nThese APIs are available starting with Core `v0.1.0-alpha.6`."
            . "\r\n\r\nGuide.\r\n"
        );
        $after = $this->snapshot();
        $this->assertCount(8, array_diff_assoc($after, $before));
        $this->assertStringContainsString('Available since `v0.1.0-alpha.5`.', $after['docs/public-api.md']);
        $this->runComposer($this->root, $arguments, expectedStatus: 1);
        $this->assertSame($after, $this->snapshot());
    }

    /** Validate all documents before modifying even the changelog. */
    public function testRejectsAmbiguousReferences(): void
    {
        $this->files->copy($this->core . 'README.md', $this->core . 'docs/troubleshooting.md', true);
        $this->files->appendToFile(
            $this->core . 'docs/troubleshooting.md',
            "\ncomposer require lakamark/nomad-relay-core:" . self::OLD
        );
        $before = $this->snapshot();
        $output = $this->runComposer($this->root, self::COMMAND, expectedStatus: 1);
        $this->assertStringContainsString('Expected exactly one reference', $output);
        $this->assertSame($before, $this->snapshot());
    }

    /** A stale plan must leave user edits intact and clean up all staged files. */
    public function testRejectsChangesBetweenPlanningAndWriting(): void
    {
        $release = new ReleasePreparer($this->root);
        $plan = $release->plan('core', ReleaseVersion::fromString('0.1.0-alpha.6'), new DateTimeImmutable());
        $this->files->appendToFile($this->core . 'docs/public-api.md', 'Local changes');
        $before = $this->snapshot();

        try {
            $release->apply($plan);
            $this->fail('Expected a stale plan error.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Document changed', $error->getMessage());
        }

        $this->assertSame($before, $this->snapshot());
    }

    /** Keep Core requirements unchanged in Toolkit examples. */
    public function testToolkitOnlyChangesItsOwnVersion(): void
    {
        $toolkit = $this->root . '/packages/toolkit/';
        $this->files->dumpFile($toolkit . 'CHANGELOG.md', "## Unreleased\n- Change.\n## 0.1.0-alpha.1");
        $this->files->dumpFile(
            $toolkit . 'README.md',
            "Once Toolkit `0.1.0-alpha.1` is available on [Packagist](url),\n"
            . '"lakamark/nomad-relay-toolkit": "^0.1.0-alpha.1",' . "\n"
            . '"lakamark/nomad-relay-core": "^0.1.0-alpha.5"'
        );
        $before = $this->snapshot();
        $this->runComposer($this->root, 'release:prepare toolkit 0.1.0-alpha.2');
        $contents = (string) file_get_contents($toolkit . 'README.md');
        $this->assertSame(2, substr_count($contents, '0.1.0-alpha.2'));
        $this->assertStringContainsString('^0.1.0-alpha.5', $contents);
        $this->assertSame($before, $this->snapshot());
    }

    /** Support the first release without installing published dependencies. */
    public function testSkeletonFirstRelease(): void
    {
        $path = $this->root . '/packages/skeleton/CHANGELOG.md';
        $this->files->dumpFile($path, "# Changelog\n\n## Unreleased\n- Initial application.\n");
        $this->runComposer($this->root, 'release:prepare skeleton 0.1.0-alpha.1 -- --date=2026-12-27');
        $this->assertStringEqualsFile($path, "# Changelog\n\n## 0.1.0-alpha.1 - 2026-12-27\n- Initial application.\n");
    }

    /** Never move a historical introduction note on the next release. */
    public function testLaterCoreReleasePreservesIntroductionNotes(): void
    {
        $this->runComposer($this->root, self::COMMAND);
        $before = $this->snapshot();
        $this->files->dumpFile(
            $this->core . 'CHANGELOG.md',
            "## Unreleased\n\n- More work.\n\n" . $before['CHANGELOG.md']
        );
        $this->runComposer($this->root, 'release:prepare core 0.1.0-alpha.7');
        $after = $this->snapshot();
        $this->assertSame($before['docs/architecture/configuration.md'], $after['docs/architecture/configuration.md']);
        $this->assertStringContainsString('Available since `v0.1.0-alpha.6`.', $after['docs/public-api.md']);
        $this->assertStringContainsString('`v0.1.0-alpha.7`. A branch name', $after['docs/public-api.md']);
    }

    /** A missing guide must stop preparation before the changelog is touched. */
    public function testMissingDocument(): void
    {
        $this->files->remove($this->core . 'docs/installation.md');
        $before = $this->snapshot();
        $output = $this->runComposer($this->root, self::COMMAND, expectedStatus: 1);
        $this->assertStringContainsString('Missing or unreadable document', $output);
        $this->assertSame($before, $this->snapshot());
    }

    /** Reject invalid CLI input without writing package files. */
    #[DataProvider('invalidArguments')]
    public function testInvalidInputLeavesFilesUntouched(string $arguments): void
    {
        $before = $this->snapshot();
        $output = $this->runComposer($this->root, 'release:prepare ' . $arguments, expectedStatus: 1);
        $this->assertStringContainsString('Release preparation failed', $output);
        $this->assertSame($before, $this->snapshot());
    }

    /**
     * Cover package selection, versions, calendar errors and option typos.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidArguments(): iterable
    {
        yield 'invalid package' => ['../core 1.0.0'];
        yield 'prefix' => ['core v1.0.0'];
        yield 'impossible date' => ['core 1.0.0 -- --date=2026-02-29'];
        yield 'misspelled preview' => ['core 1.0.0 -- --dryrun'];
        yield 'repeated flag' => ['core 1.0.0 -- --dry-run --dry-run'];
    }

    /**
     * Capture file names and exact contents, including temporary files.
     *
     * @return array<string, string>
     */
    private function snapshot(): array
    {
        $snapshot = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->core));
        foreach ($files as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile()) {
                $name = substr($file->getPathname(), strlen($this->core));
                $snapshot[str_replace('\\', '/', $name)] = (string) file_get_contents($file->getPathname());
            }
        }
        ksort($snapshot);

        return $snapshot;
    }
}
