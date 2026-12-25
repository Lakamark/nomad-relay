<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support\Architecture;

use Generator;
use PhpToken;

/**
 * Inspects PHP source code for forbidden namespace references.
 *
 * Uses native PHP tokens without executing the inspected code.
 */
final class NamespaceDependencyInspector
{
    /**
     * Returns forbidden namespace references in discovery order.
     *
     * @param string $source PHP source code to inspect.
     * @param list<string> $forbiddenNamespaces Forbidden namespace prefixes.
     *
     * @return list<string>
     */
    public function inspect(
        string $source,
        array $forbiddenNamespaces,
    ): array {
        $dependencies = [];

        foreach ($this->references($source) as $name) {
            foreach ($forbiddenNamespaces as $namespace) {
                if ($this->belongsToNamespace($name, $namespace)) {
                    $dependencies[] = $name;

                    break;
                }
            }
        }

        return $dependencies;
    }

    /**
     * Extracts qualified PHP references and reconstructs
     * names declared through grouped imports.
     *
     * @return Generator<int, string>
     */
    private function references(string $source): Generator
    {
        $tokens = array_values(array_filter(
            PhpToken::tokenize($source),
            static fn (PhpToken $token): bool => !$token->isIgnorable(),
        ));

        $groupPrefix = null;
        $count = count($tokens);

        for ($index = 0; $index < $count; $index++) {
            $token = $tokens[$index];

            if ($groupPrefix !== null) {
                if ($token->is('}')) {
                    $groupPrefix = null;

                    continue;
                }

                if ($token->is(T_AS)) {
                    $index++;

                    continue;
                }

                if ($token->is([T_STRING, T_NAME_QUALIFIED])) {
                    yield $groupPrefix . '\\' . $token->text;
                }

                continue;
            }

            if (
                !$token->is([
                T_STRING,
                T_NAME_QUALIFIED,
                T_NAME_FULLY_QUALIFIED,
                ])
            ) {
                continue;
            }

            $name = ltrim($token->text, '\\');

            if (
                isset($tokens[$index + 1], $tokens[$index + 2])
                && $tokens[$index + 1]->is(T_NS_SEPARATOR)
                && $tokens[$index + 2]->is('{')
            ) {
                $groupPrefix = $name;
                $index += 2;

                continue;
            }

            if (!$token->is(T_STRING)) {
                yield $name;
            }
        }
    }

    /**
     * Determines whether a qualified name belongs to a namespace.
     *
     * Namespace comparisons are case-insensitive and respect
     * namespace segment boundaries.
     */
    private function belongsToNamespace(
        string $name,
        string $namespace,
    ): bool {
        $prefix = strtolower(trim($namespace, '\\'));
        $name = strtolower($name);

        return $name === $prefix
            || str_starts_with($name, $prefix . '\\');
    }
}
