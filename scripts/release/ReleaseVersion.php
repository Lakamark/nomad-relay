<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Release;

use InvalidArgumentException;

/**
 * Represents an immutable release version supported by the monorepo.
 *
 * Supported formats include stable releases and numbered alpha,
 * beta and release candidate versions.
 *
 * Git tag prefixes and build metadata are intentionally excluded.
 */
final readonly class ReleaseVersion
{
    /**
     * Match supported release versions and capture the optional
     * prerelease channel.
     *
     * Stable versions follow X.Y.Z.
     * Prerelease versions follow X.Y.Z-{alpha|beta|rc}.N.
     *
     * Numeric components cannot contain leading zeroes.
     * Prerelease numbers must be greater than zero.
     */
    private const string PATTERN =
        '/\A'
        . '(?:0|[1-9][0-9]*)'
        . '\.(?:0|[1-9][0-9]*)'
        . '\.(?:0|[1-9][0-9]*)'
        . '(?:-(?<channel>alpha|beta|rc)\.[1-9][0-9]*)?'
        . '\z/';

    /**
     * Store a validated version and its resolved release channel.
     */
    private function __construct(
        public string $value,
        private ReleaseChannel $releaseChannel,
    ) {
    }

    /**
     * Create a release version from its exact textual representation.
     *
     * Versions without a prerelease suffix belong to the stable
     * release channel.
     *
     * @throws InvalidArgumentException If the release version is invalid.
     */
    public static function fromString(string $value): self
    {
        if (preg_match(self::PATTERN, $value, $matches) !== 1) {
            throw new InvalidArgumentException(
                'Invalid release version. Expected X.Y.Z or X.Y.Z-{alpha|beta|rc}.N.'
            );
        }

        $channel = isset($matches['channel'])
            ? ReleaseChannel::from($matches['channel'])
            : ReleaseChannel::Stable;

        return new self($value, $channel);
    }

    /**
     * Return the Git tag associated with this release version.
     *
     * The original release version remains unchanged.
     * No Git command is executed.
     */
    public function tag(): string
    {
        return 'v' . $this->value;
    }

    /**
     * Return the publication channel of this release version.
     */
    public function channel(): ReleaseChannel
    {
        return $this->releaseChannel;
    }

    /**
     * Determine whether this version represents a prerelease.
     */
    public function isPrerelease(): bool
    {
        return $this->releaseChannel !== ReleaseChannel::Stable;
    }

    /**
     * Determine whether this release version is strictly newer
     * than the supplied version.
     *
     * Numeric version components take precedence over release
     * channels. Equivalent versions are never considered newer.
     *
     * Both versions have already been validated during construction.
     */
    public function isNewerThan(self $current): bool
    {
        return version_compare($this->value, $current->value, '>');
    }
}
