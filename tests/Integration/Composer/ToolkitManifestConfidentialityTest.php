<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Composer;

use NomadRelay\Monorepo\Tests\Support\Composer\ToolkitManifestTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Checks that rejected manifests do not expose credentials on STDERR.
 */
final class ToolkitManifestConfidentialityTest extends ToolkitManifestTestCase
{
    /**
     * Checks the actual error stream for sensitive values from rejected manifests.
     *
     * @param non-empty-list<string> $secrets
     */
    #[DataProvider('sensitiveManifestProvider')]
    public function testKeepsSensitiveValuesOutOfStderr(string $invalid, array $secrets): void
    {
        $stderr = $this->assertRejectedRefreshPreservesFiles($invalid);

        foreach ($secrets as $secret) {
            $this->assertStringContainsString($secret, $invalid);
            $this->assertStringNotContainsString($secret, $stderr);
        }
    }

    /**
     * Exercises JSON parsing and requirement validation with synthetic credentials.
     *
     * @return iterable<string, array{string, non-empty-list<string>}>
     */
    public static function sensitiveManifestProvider(): iterable
    {
        $token = 'demo_token_74a29f';
        $password = 'demo-password-83c12';
        $host = 'private-repo.example.invalid';
        $project = 'confidential-project-32';
        $url = "https://reader:{$password}@{$host}/{$project}.git";

        $cases = [
            'API token' => [['config' => ['bearer' => ['api.example.invalid' => $token]]], [$token]],
            'password' => [['config' => ['http-basic' => [
                'auth.example.invalid' => ['username' => 'reader', 'password' => $password],
            ]]], [$password]],
            'private repository URL' => [
                ['repositories' => [['type' => 'vcs', 'url' => $url]]],
                [$url, $host, $project, $password],
            ],
        ];

        foreach ($cases as $case => [$data, $secrets]) {
            $data['require'] = ['lakamark/nomad-relay-core' => '^0.1.0-alpha.5'];
            $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES;
            yield $case . ' in malformed JSON' => [json_encode($data, $flags) . '}', $secrets];

            $data['require']['lakamark/nomad-relay-core'] = null;
            yield $case . ' with invalid Core constraint' => [json_encode($data, $flags), $secrets];
        }
    }
}
