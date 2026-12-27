<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit\Release;

use InvalidArgumentException;
use NomadRelay\Monorepo\Release\ReleaseChannel;
use NomadRelay\Monorepo\Release\ReleaseVersion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the release version format supported by the monorepo.
 *
 * Release versions use a numeric major, minor and patch component
 * with an optional numbered prerelease suffix.
 */
final class ReleaseVersionTest extends TestCase
{
    /**
     * Ensure supported release versions preserve their original value.
     */
    #[DataProvider('validVersions')]
    public function testAcceptsValidReleaseVersion(string $value): void
    {
        $version = ReleaseVersion::fromString($value);

        $this->assertSame($value, $version->value);
    }

    /**
     * Ensure malformed or unsupported versions are rejected explicitly.
     */
    #[DataProvider('invalidVersions')]
    public function testRejectsInvalidReleaseVersion(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->expectExceptionMessageIs(
            'Invalid release version. Expected X.Y.Z or X.Y.Z-{alpha|beta|rc}.N.'
        );

        ReleaseVersion::fromString($value);
    }

    /**
     * Ensure Git tags use a lowercase version prefix without
     * modifying the original release version.
     */
    #[DataProvider('validVersions')]
    public function testGeneratesGitTag(string $value): void
    {
        $version = ReleaseVersion::fromString($value);

        $this->assertSame('v' . $value, $version->tag());
        $this->assertSame($value, $version->value);
    }

    /**
     * Ensure each version resolves to its expected release channel.
     */
    #[DataProvider('releaseChannels')]
    public function testIdentifiesReleaseChannel(
        string $value,
        ReleaseChannel $expectedChannel,
        bool $expectedPrerelease,
    ): void {
        $version = ReleaseVersion::fromString($value);

        $this->assertSame($expectedChannel, $version->channel());
        $this->assertSame($expectedPrerelease, $version->isPrerelease());
    }

    /**
     * Ensure the release channel exposes the expected string value.
     */
    #[DataProvider('channelValues')]
    public function testExposesReleaseChannelValue(
        ReleaseChannel $channel,
        string $expected,
    ): void {
        $this->assertSame($expected, $channel->value);
    }

    /**
     * Ensure release versions follow the expected precedence rules.
     */
    #[DataProvider('versionComparisons')]
    public function testDeterminesWhetherVersionIsNewer(
        string $candidate,
        string $current,
        bool $expected,
    ): void {
        $candidateVersion = ReleaseVersion::fromString($candidate);
        $currentVersion = ReleaseVersion::fromString($current);

        $this->assertSame(
            $expected,
            $candidateVersion->isNewerThan($currentVersion)
        );
    }

    /**
     * Provide supported stable and prerelease versions.
     *
     * @return iterable<string, array{string}>
     */
    public static function validVersions(): iterable
    {
        yield 'initial version' => ['0.0.0'];

        yield 'first patch' => ['0.0.1'];

        yield 'first minor' => ['0.1.0'];

        yield 'first stable release' => ['1.0.0'];

        yield 'stable patch release' => ['1.0.1'];

        yield 'stable minor release' => ['1.2.0'];

        yield 'stable major release' => ['2.0.0'];

        yield 'multiple digits' => ['12.25.103'];

        yield 'first alpha' => ['0.1.0-alpha.1'];

        yield 'current target alpha' => ['0.1.0-alpha.6'];

        yield 'multiple digit alpha' => ['0.1.0-alpha.125'];

        yield 'first beta' => ['0.1.0-beta.1'];

        yield 'multiple digit beta' => ['1.2.3-beta.12'];

        yield 'first release candidate' => ['1.0.0-rc.1'];

        yield 'multiple digit release candidate' => ['2.0.0-rc.25'];

        yield 'large version components' => ['100.200.300-alpha.42'];
    }

    /**
     * Provide malformed versions and formats outside the supported
     * release conventions.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidVersions(): iterable
    {
        // Empty values and whitespace.
        yield 'empty string' => [''];
        yield 'whitespace only' => ['   '];
        yield 'tab only' => ["\t"];
        yield 'leading whitespace' => [' 1.0.0'];
        yield 'trailing whitespace' => ['1.0.0 '];
        yield 'surrounding whitespace' => [' 1.0.0 '];
        yield 'trailing newline' => ["1.0.0\n"];
        yield 'Windows line ending' => ["1.0.0\r\n"];

        // Git tag prefixes.
        yield 'lowercase version prefix' => ['v1.0.0'];
        yield 'uppercase version prefix' => ['V1.0.0'];
        yield 'prefixed alpha' => ['v0.1.0-alpha.6'];

        // Missing or additional components.
        yield 'major only' => ['1'];
        yield 'missing patch' => ['1.0'];
        yield 'missing major' => ['.1.0'];
        yield 'missing minor' => ['1..0'];
        yield 'empty patch' => ['1.0.'];
        yield 'extra component' => ['1.0.0.1'];
        yield 'trailing separator' => ['1.0.0.'];

        // Invalid numeric components.
        yield 'negative major' => ['-1.0.0'];
        yield 'negative minor' => ['1.-1.0'];
        yield 'negative patch' => ['1.0.-1'];
        yield 'positive sign' => ['+1.0.0'];
        yield 'leading zero in major' => ['01.0.0'];
        yield 'leading zero in minor' => ['1.01.0'];
        yield 'leading zero in patch' => ['1.0.01'];
        yield 'alphabetic major' => ['a.0.0'];
        yield 'alphabetic minor' => ['1.b.0'];
        yield 'alphabetic patch' => ['1.0.c'];

        // Invalid prerelease formats.
        yield 'missing prerelease name' => ['1.0.0-'];
        yield 'missing alpha number' => ['1.0.0-alpha'];
        yield 'missing beta number' => ['1.0.0-beta'];
        yield 'missing rc number' => ['1.0.0-rc'];
        yield 'empty prerelease number' => ['1.0.0-alpha.'];
        yield 'zero prerelease number' => ['1.0.0-alpha.0'];
        yield 'negative prerelease number' => ['1.0.0-alpha.-1'];
        yield 'leading zero in prerelease' => ['1.0.0-alpha.01'];
        yield 'alphabetic prerelease number' => ['1.0.0-alpha.one'];
        yield 'additional prerelease component' => ['1.0.0-alpha.1.2'];
        yield 'missing prerelease separator' => ['1.0.0-alpha1'];
        yield 'incorrect prerelease separator' => ['1.0.0-alpha-1'];

        // Unsupported release channels.
        yield 'uppercase alpha' => ['1.0.0-ALPHA.1'];
        yield 'mixed case beta' => ['1.0.0-Beta.1'];
        yield 'uppercase rc' => ['1.0.0-RC.1'];
        yield 'development channel' => ['1.0.0-dev.1'];
        yield 'preview channel' => ['1.0.0-preview.1'];
        yield 'snapshot channel' => ['1.0.0-snapshot.1'];
        yield 'unknown channel' => ['1.0.0-custom.1'];

        // Unsupported build metadata.
        yield 'build metadata' => ['1.0.0+build.1'];
        yield 'alpha with metadata' => ['1.0.0-alpha.1+build.1'];

        // Unexpected characters.
        yield 'internal whitespace' => ['1. 0.0'];
        yield 'comma separators' => ['1,0,0'];
        yield 'underscore separators' => ['1_0_0'];
        yield 'slash separators' => ['1/0/0'];
        yield 'null byte' => ["1.0.0\0"];
        yield 'embedded newline' => ["1.0.0\n1.0.1"];
    }

    /**
     * Provide release versions with their expected publication
     * channels and prerelease status.
     *
     * @return iterable<string, array{string, ReleaseChannel, bool}>
     */
    public static function releaseChannels(): iterable
    {
        // Alpha releases.
        yield 'first alpha' => [
            '0.1.0-alpha.1',
            ReleaseChannel::Alpha,
            true,
        ];

        yield 'current target alpha' => [
            '0.1.0-alpha.6',
            ReleaseChannel::Alpha,
            true,
        ];

        yield 'multiple digit alpha' => [
            '1.2.3-alpha.125',
            ReleaseChannel::Alpha,
            true,
        ];

        // Beta releases.
        yield 'first beta' => [
            '0.1.0-beta.1',
            ReleaseChannel::Beta,
            true,
        ];

        yield 'multiple digit beta' => [
            '1.2.3-beta.25',
            ReleaseChannel::Beta,
            true,
        ];

        // Release candidates.
        yield 'first release candidate' => [
            '1.0.0-rc.1',
            ReleaseChannel::ReleaseCandidate,
            true,
        ];

        yield 'multiple digit release candidate' => [
            '2.5.10-rc.42',
            ReleaseChannel::ReleaseCandidate,
            true,
        ];

        // Stable release format.
        yield 'initial version' => [
            '0.0.0',
            ReleaseChannel::Stable,
            false,
        ];

        yield 'pre-1.0 without prerelease suffix' => [
            '0.1.0',
            ReleaseChannel::Stable,
            false,
        ];

        yield 'first major release' => [
            '1.0.0',
            ReleaseChannel::Stable,
            false,
        ];

        yield 'patch release' => [
            '1.0.1',
            ReleaseChannel::Stable,
            false,
        ];

        yield 'minor release' => [
            '1.2.0',
            ReleaseChannel::Stable,
            false,
        ];

        yield 'multiple digit stable release' => [
            '100.200.300',
            ReleaseChannel::Stable,
            false,
        ];
    }

    /**
     * Provide the canonical string representation of each
     * supported release channel.
     *
     * @return iterable<string, array{ReleaseChannel, string}>
     */
    public static function channelValues(): iterable
    {
        yield 'alpha' => [
            ReleaseChannel::Alpha,
            'alpha',
        ];

        yield 'beta' => [
            ReleaseChannel::Beta,
            'beta',
        ];

        yield 'release candidate' => [
            ReleaseChannel::ReleaseCandidate,
            'rc',
        ];

        yield 'stable' => [
            ReleaseChannel::Stable,
            'stable',
        ];
    }

    /**
     * Provide release versions covering upgrades, downgrades,
     * equivalent versions and release channel transitions.
     *
     * @return iterable<string, array{string, string, bool}>
     */
    public static function versionComparisons(): iterable
    {
        // Equivalent versions.
        yield 'identical stable versions' => [
            '1.0.0', '1.0.0', false,
        ];

        yield 'identical alpha versions' => [
            '0.1.0-alpha.6', '0.1.0-alpha.6', false,
        ];

        yield 'identical beta versions' => [
            '1.0.0-beta.2', '1.0.0-beta.2', false,
        ];

        yield 'identical release candidates' => [
            '1.0.0-rc.1', '1.0.0-rc.1', false,
        ];

        // Stable upgrades.
        yield 'patch upgrade' => [
            '1.0.1', '1.0.0', true,
        ];

        yield 'minor upgrade' => [
            '1.1.0', '1.0.9', true,
        ];

        yield 'major upgrade' => [
            '2.0.0', '1.99.99', true,
        ];

        yield 'multiple digit patch upgrade' => [
            '1.0.10', '1.0.9', true,
        ];

        yield 'multiple digit minor upgrade' => [
            '1.10.0', '1.9.9', true,
        ];

        yield 'multiple digit major upgrade' => [
            '10.0.0', '9.99.99', true,
        ];

        // Stable downgrades.
        yield 'patch downgrade' => [
            '1.0.0', '1.0.1', false,
        ];

        yield 'minor downgrade' => [
            '1.0.9', '1.1.0', false,
        ];

        yield 'major downgrade' => [
            '1.99.99', '2.0.0', false,
        ];

        // Prerelease upgrades.
        yield 'next Core alpha release' => [
            '0.1.0-alpha.6', '0.1.0-alpha.5', true,
        ];

        yield 'multiple digit alpha upgrade' => [
            '1.0.0-alpha.10', '1.0.0-alpha.9', true,
        ];

        yield 'beta upgrade' => [
            '1.0.0-beta.2', '1.0.0-beta.1', true,
        ];

        yield 'release candidate upgrade' => [
            '1.0.0-rc.10', '1.0.0-rc.9', true,
        ];

        // Prerelease downgrades.
        yield 'alpha downgrade' => [
            '0.1.0-alpha.5', '0.1.0-alpha.6', false,
        ];

        yield 'beta downgrade' => [
            '1.0.0-beta.1', '1.0.0-beta.2', false,
        ];

        yield 'release candidate downgrade' => [
            '1.0.0-rc.9', '1.0.0-rc.10', false,
        ];

        // Forward channel transitions.
        yield 'alpha to beta' => [
            '1.0.0-beta.1', '1.0.0-alpha.99', true,
        ];

        yield 'beta to release candidate' => [
            '1.0.0-rc.1', '1.0.0-beta.99', true,
        ];

        yield 'release candidate to stable' => [
            '1.0.0', '1.0.0-rc.99', true,
        ];

        yield 'alpha directly to stable' => [
            '1.0.0', '1.0.0-alpha.1', true,
        ];

        yield 'beta directly to stable' => [
            '1.0.0', '1.0.0-beta.1', true,
        ];

        // Reverse channel transitions.
        yield 'beta to alpha' => [
            '1.0.0-alpha.99', '1.0.0-beta.1', false,
        ];

        yield 'release candidate to beta' => [
            '1.0.0-beta.99', '1.0.0-rc.1', false,
        ];

        yield 'stable to release candidate' => [
            '1.0.0-rc.99', '1.0.0', false,
        ];

        yield 'stable to alpha' => [
            '1.0.0-alpha.1', '1.0.0', false,
        ];

        // Numeric version takes precedence over the release channel.
        yield 'next patch alpha after stable' => [
            '1.0.1-alpha.1', '1.0.0', true,
        ];

        yield 'next minor alpha after stable' => [
            '1.1.0-alpha.1', '1.0.0', true,
        ];

        yield 'next major alpha after stable' => [
            '2.0.0-alpha.1', '1.99.99', true,
        ];

        yield 'older stable before newer alpha' => [
            '1.0.0', '1.1.0-alpha.1', false,
        ];
    }
}
