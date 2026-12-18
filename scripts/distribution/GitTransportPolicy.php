<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

/**
 * Restricts package fetches to the intersection of project, Git
 * configuration and inherited environment permissions.
 */
final class GitTransportPolicy
{
    private const DEFAULTS = [
        'https' => 'always',
        'ssh' => 'always',
        'file' => 'user',
    ];

    /**
     * Checks an explicit URL scheme before Git applies URL rewrites.
     */
    public function supportsScheme(string $scheme): bool
    {
        return isset(self::DEFAULTS[strtolower($scheme)]);
    }

    /**
     * Returns the GIT_ALLOW_PROTOCOL value for the child process.
     * An empty list denies all transports. Unknown policies fail closed.
     *
     * @param array<string, string> $config Effective Git configuration values.
     * @param array<string, string> $environment Parent process environment.
     */
    public function allowedProtocols(array $config, array $environment): string
    {
        $inherited = isset($environment['GIT_ALLOW_PROTOCOL'])
            ? explode(':', $environment['GIT_ALLOW_PROTOCOL'])
            : array_keys(self::DEFAULTS);
        $fromUser = ($environment['GIT_PROTOCOL_FROM_USER'] ?? '1') === '1';
        $allowed = [];

        foreach (self::DEFAULTS as $protocol => $default) {
            if (!in_array($protocol, $inherited, true)) {
                continue;
            }

            $policy = strtolower(
                $config['protocol.' . $protocol . '.allow'] ?? $config['protocol.allow'] ?? $default,
            );

            if ($policy === 'always' || ($policy === 'user' && $fromUser)) {
                $allowed[] = $protocol;
            }
        }

        return implode(':', $allowed);
    }
}
