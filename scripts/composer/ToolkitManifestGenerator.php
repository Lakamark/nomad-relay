<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Composer;

use JsonException;
use RuntimeException;
use stdClass;

/**
 * Builds a local Toolkit manifest while preserving unrelated public settings.
 */
final class ToolkitManifestGenerator
{
    /**
     * Converts public JSON to local JSON without reading files or invoking Composer.
     *
     * @throws JsonException When the JSON is malformed.
     * @throws RuntimeException When the Core requirement is missing or invalid.
     */
    public function generate(string $contents): string
    {
        $manifest = json_decode($contents, flags: JSON_THROW_ON_ERROR);

        $constraint = $manifest->require->{'lakamark/nomad-relay-core'} ?? null;

        if (!$manifest instanceof stdClass || !is_string($constraint) || trim($constraint) === '') {
            throw new RuntimeException('Expected a Toolkit manifest requiring NomadRelay Core.');
        }

        return $this->encodeLocalManifest($manifest);
    }

    /**
     * Links the sibling Core checkout under a predictable development version.
     *
     * @return array{type: string, url: string, options: array{symlink: bool, versions: array<string, string>}}
     */
    private function createLocalCoreRepository(): array
    {
        return [
            'type' => 'path',
            'url' => '../core',
            'options' => [
                'symlink' => true,
                'versions' => [
                    'lakamark/nomad-relay-core' => 'dev-main',
                ],
            ],
        ];
    }

    /**
     * Gives the sibling Core checkout priority while keeping other repositories.
     */
    private function encodeLocalManifest(stdClass $manifest): string
    {
        $manifest->require->{'lakamark/nomad-relay-core'} = 'dev-main';

        $repositories = (array) ($manifest->repositories ?? []);
        $local = $this->createLocalCoreRepository();

        foreach ($repositories as $key => $repository) {
            if (($repository->type ?? null) !== 'path' || !is_string($repository->url ?? null)) {
                continue;
            }

            // Normalize only for comparison so unrelated repository URLs stay untouched.
            $path = rtrim(str_replace('\\', '/', $repository->url), '/');

            if ($path === $local['url']) {
                unset($repositories[$key]);
            }
        }

        $manifest->repositories = [$local, ...$repositories];

        return json_encode(
            $manifest,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ) . "\n";
    }
}
