<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Distribution;

use InvalidArgumentException;
use Random\RandomException;
use RuntimeException;
use Throwable;

/**
 * Provides access to a local Git repository for package
 * distribution operations.
 *
 * Git commands are executed directly without an intermediate shell.
 */
final readonly class GitRepository
{
    private GitTransportPolicy $transportPolicy;

    /**
     * @param string $directory Working directory of the Git repository.
     *
     * @throws InvalidArgumentException When the directory does not exist.
     */
    public function __construct(
        private string $directory,
    ) {
        if (!is_dir($this->directory)) {
            throw new InvalidArgumentException(
                'The Git repository directory does not exist.',
            );
        }

        $this->transportPolicy = new GitTransportPolicy();
    }

    /**
     * Resolves the Git tree associated with an existing reference.
     *
     * The returned identifier represents the versioned contents
     * independently of commit metadata.
     *
     * @param string $reference Git reference to resolve.
     *
     * @throws InvalidArgumentException When the reference is empty,
     *                                  blank or contains null bytes.
     * @throws RuntimeException When Git cannot resolve the tree.
     */
    public function resolveTree(string $reference): string
    {
        $this->validateReference($reference);

        return $this->run(
            'rev-parse',
            '--verify',
            '--end-of-options',
            $reference . '^{tree}',
        );
    }

    /**
     * Resolves the Git tree of a directory at a specific revision.
     *
     * The reference is resolved to a commit before inspecting the
     * directory to ensure a consistent repository snapshot.
     *
     * @param string $reference Git reference identifying the revision.
     * @param string $prefix Repository-relative directory path.
     *
     * @throws InvalidArgumentException When the reference or prefix
     *                                  is invalid.
     * @throws RuntimeException When Git cannot resolve the revision,
     *                          the directory is missing or the resolved
     *                          object is not a tree.
     */
    public function resolveSubtree(
        string $reference,
        string $prefix,
    ): string {
        $this->validateSubtreePrefix($prefix);

        $commit = $this->resolveCommit($reference);

        $object = $this->run(
            'rev-parse',
            '--verify',
            '--end-of-options',
            $commit . ':' . $prefix,
        );

        $this->assertTreeObject($object);

        return $object;
    }

    /**
     * Resolves a Git reference to its full commit identifier.
     *
     * The reference must resolve to a commit object.
     *
     * @param string $reference Git reference to resolve.
     *
     * @throws InvalidArgumentException When the reference is empty,
     *                                  blank or contains null bytes.
     * @throws RuntimeException When Git cannot resolve the commit.
     */
    public function resolveCommit(string $reference): string
    {
        $this->validateReference($reference);

        return $this->run(
            'rev-parse',
            '--verify',
            '--end-of-options',
            $reference . '^{commit}',
        );
    }

    /**
     * Determines whether a commit is an ancestor of another commit.
     *
     * A commit is considered an ancestor of itself.
     *
     * @param string $ancestor Reference identifying the potential ancestor.
     * @param string $descendant Reference identifying the descendant.
     *
     * @throws InvalidArgumentException When either reference is empty,
     *                                  blank or contains null bytes.
     * @throws RuntimeException When Git cannot determine ancestry.
     */
    public function isAncestor(
        string $ancestor,
        string $descendant,
    ): bool {
        $this->validateReference($ancestor);
        $this->validateReference($descendant);

        return $this->runPredicate(
            'merge-base',
            '--is-ancestor',
            '--end-of-options',
            $ancestor,
            $descendant,
        );
    }

    /**
     * Determines whether two commits share a common ancestor.
     *
     * Related commits may belong to divergent branches while still
     * sharing a common Git history.
     *
     * @param string $first First Git reference.
     * @param string $second Second Git reference.
     *
     * @throws InvalidArgumentException When a reference is invalid.
     * @throws RuntimeException When Git cannot determine whether
     *                          a common ancestor exists.
     */
    public function hasCommonAncestor(
        string $first,
        string $second,
    ): bool {
        $this->validateReference($first);
        $this->validateReference($second);

        return $this->runPredicate(
            'merge-base',
            '--end-of-options',
            $first,
            $second,
        );
    }

    /**
     * Fetches a remote branch and returns its commit identifier.
     *
     * Each operation uses a unique temporary reference to avoid
     * interference between concurrent fetch operations.
     *
     * The existing FETCH_HEAD, local branches, tags and working
     * directory are preserved.
     *
     * @param string $remote Remote repository URL or local repository path.
     * @param string $branch Short Git branch name.
     *
     * @return string Full commit identifier of the fetched branch.
     *
     * @throws InvalidArgumentException When the remote or branch name
     *                                  is invalid.
     * @throws RuntimeException When Git cannot fetch, resolve or
     *                          remove the temporary reference.
     * @throws RandomException When a temporary reference
     *                                 identifier cannot be generated.
     */
    public function fetchBranch(
        string $remote,
        string $branch,
    ): string {
        $this->validateRemote($remote);
        $this->validateBranchName($branch);

        $temporaryReference = 'refs/nomadrelay/fetch/'
            . bin2hex(random_bytes(16));

        $failure = null;

        try {
            $this->run(
                'fetch',
                '--no-tags',
                '--no-recurse-submodules',
                '--no-write-fetch-head',
                '--refmap=',
                '--',
                $remote,
                'refs/heads/' . $branch . ':' . $temporaryReference,
            );

            return $this->resolveCommit($temporaryReference);
        } catch (Throwable $exception) {
            $failure = $exception;
            throw $exception;
        } finally {
            try {
                $this->run('update-ref', '--no-deref', '-d', $temporaryReference);
            } catch (RuntimeException $cleanup) {
                if ($failure === null) {
                    throw $cleanup;
                }

                throw new RuntimeException(
                    $failure->getMessage() . ' Cleanup also failed: ' . $cleanup->getMessage(),
                    $failure->getCode(),
                    $failure,
                );
            }
        }
    }

    /**
     * Determines whether the repository has a shallow Git history.
     *
     * Shallow repositories may lack the commit history required for
     * reproducible subtree extraction and ancestry verification.
     *
     * @throws RuntimeException When Git cannot determine the repository
     *                          status or returns an unexpected value.
     */
    public function isShallowRepository(): bool
    {
        $result = $this->run(
            'rev-parse',
            '--is-shallow-repository',
        );

        return match ($result) {
            'true' => true,
            'false' => false,
            default => throw new RuntimeException(
                'Unexpected Git shallow repository status.',
            ),
        };
    }

    /**
     * Extracts the history of a package directory at a specific revision.
     *
     * The reference is resolved to a commit before extraction to ensure
     * that all operations use the same repository snapshot.
     *
     * The resulting commit contains the package contents at its root.
     * No distribution branch is created or published.
     *
     * @param string $prefix Repository-relative package directory.
     * @param string $reference Git reference identifying the source revision.
     *
     * @throws InvalidArgumentException When the prefix or reference
     *                                  is invalid.
     * @throws RuntimeException When the repository is shallow,
     *                          the package is missing or extraction fails.
     */
    public function splitSubtree(
        string $prefix,
        string $reference = 'HEAD',
    ): string {
        $this->validateSubtreePrefix($prefix);
        $this->validateReference($reference);

        if ($this->isShallowRepository()) {
            throw new RuntimeException(
                'Cannot split a subtree from a shallow Git repository.',
            );
        }

        $sourceCommit = $this->resolveCommit($reference);

        $this->assertTreeObject($sourceCommit . ':' . $prefix);

        $commit = $this->run(
            'subtree',
            'split',
            '--prefix=' . $prefix,
            $sourceCommit,
        );

        if (preg_match('/^(?:[0-9a-f]{40}|[0-9a-f]{64})$/D', $commit) !== 1) {
            throw new RuntimeException(
                'Git subtree split returned an invalid commit identifier.',
            );
        }

        return $commit;
    }

    /**
     * Creates a local branch pointing to an existing commit.
     *
     * The current branch and working tree remain unchanged.
     * Existing branches are never overwritten.
     *
     * @param string $branch Local branch name.
     * @param string $commit Git reference identifying the source commit.
     *
     * @throws InvalidArgumentException When the branch name or reference is invalid.
     * @throws RuntimeException When the commit cannot be resolved
     *                          or the branch cannot be created.
     */
    public function createBranch(
        string $branch,
        string $commit,
    ): void {
        $this->validateBranchName($branch);

        $resolvedCommit = $this->resolveCommit($commit);

        $this->run(
            'branch',
            '--no-track',
            '--',
            $branch,
            $resolvedCommit,
        );
    }

    /**
     * Validates a repository-relative Git subtree prefix.
     *
     * Prefixes must use forward slashes and canonical path segments.
     * Absolute paths, traversal segments and option-like prefixes
     * are rejected before executing Git.
     *
     * @throws InvalidArgumentException When the prefix is invalid.
     */
    private function validateSubtreePrefix(string $prefix): void
    {
        if (
            $prefix === ''
            || trim($prefix) !== $prefix
            || str_starts_with($prefix, '/')
            || str_starts_with($prefix, '-')
            || str_contains($prefix, '\\')
            || preg_match('/^[a-zA-Z]:/', $prefix) === 1
            || preg_match('/[\x00-\x1F\x7F]/', $prefix) === 1
        ) {
            throw new InvalidArgumentException(
                'Invalid Git subtree prefix.',
            );
        }

        foreach (explode('/', $prefix) as $segment) {
            if (
                $segment === ''
                || $segment === '.'
                || $segment === '..'
            ) {
                throw new InvalidArgumentException(
                    'Invalid Git subtree prefix.',
                );
            }
        }
    }

    /**
     * Validates a Git reference before executing a Git command.
     *
     * Reference resolution and existence checks are delegated to Git.
     *
     * @throws InvalidArgumentException When the reference is empty,
     *                                  blank or contains null bytes.
     */
    private function validateReference(string $reference): void
    {
        if (str_contains($reference, "\0")) {
            throw new InvalidArgumentException(
                'The Git reference must not contain null bytes.',
            );
        }

        if (trim($reference) === '') {
            throw new InvalidArgumentException(
                'The Git reference must not be empty.',
            );
        }
    }

    /**
     * Validates a Git remote before fetching a branch.
     *
     * Local repository paths and SSH-style repository addresses
     * are supported alongside HTTPS, SSH and file URLs.
     *
     * Leading and trailing whitespace, control characters,
     * option-like arguments and unsupported URL schemes are rejected.
     *
     * @throws InvalidArgumentException When the remote is invalid
     *                                  or its protocol is unsupported.
     */
    private function validateRemote(string $remote): void
    {
        $this->validateReference($remote);

        if (
            str_starts_with($remote, '-')
            || trim($remote) !== $remote
            || preg_match('/[\x00-\x1F\x7F]/', $remote) === 1
        ) {
            throw new InvalidArgumentException(
                'Invalid Git remote.',
            );
        }

        if (
            preg_match(
                '~^([a-z][a-z0-9+.-]*)://~i',
                $remote,
                $matches,
            ) === 1
            && !$this->transportPolicy->supportsScheme($matches[1])
        ) {
            throw new InvalidArgumentException(
                'Unsupported Git remote protocol.',
            );
        }
    }

    /**
     * Validates a short Git branch name.
     *
     * Fully qualified references and option-like names are rejected.
     * Git remains responsible for validating reference syntax.
     *
     * @throws InvalidArgumentException When the branch name is invalid.
     * @throws RuntimeException When Git cannot perform validation.
     */
    private function validateBranchName(string $branch): void
    {
        $this->validateReference($branch);

        if (
            str_starts_with($branch, '-')
            || str_starts_with($branch, 'refs/')
        ) {
            throw new InvalidArgumentException(
                'Invalid Git branch name.',
            );
        }

        if (!$this->runPredicate(
            'check-ref-format',
            'refs/heads/' . $branch,
        )) {
            throw new InvalidArgumentException(
                'Invalid Git branch name.',
            );
        }
    }

    /**
     * Executes a Git command that requires a successful exit code.
     *
     * @throws RuntimeException When the command fails.
     */
    private function run(string ...$arguments): string
    {
        $result = $this->execute(...$arguments);

        if ($result['exitCode'] !== 0) {
            throw $this->commandFailed(
                exitCode: $result['exitCode'],
                error: $result['error'],
            );
        }

        return trim($result['output']);
    }

    /**
     * Verifies that a Git object resolves to a directory tree.
     *
     * @param string $object Git object identifier or revision expression.
     *
     * @throws RuntimeException When the object cannot be resolved
     *                          or does not represent a tree.
     */
    private function assertTreeObject(string $object): void
    {
        $type = $this->run(
            'cat-file',
            '-t',
            $object,
        );

        if ($type !== 'tree') {
            throw new RuntimeException(
                'The Git subtree prefix must reference a directory.',
            );
        }
    }

    /**
     * Builds an isolated environment for Git fetch operations.
     *
     * Protocols must satisfy both the distribution policy and
     * existing Git configuration and environment restrictions.
     *
     * @return array<string, string>
     *
     * @throws RuntimeException When Git configuration cannot be read.
     */
    private function buildFetchEnvironment(): array
    {
        $environment = getenv();

        $environment['GIT_ALLOW_PROTOCOL'] = $this->transportPolicy->allowedProtocols(
            $this->readTransportConfig(),
            $environment,
        );
        $environment['LC_ALL'] = 'C';

        return $environment;
    }

    /**
     * Reads all relevant scopes in one invocation. Git emits entries in
     * precedence order, so the last value for each key wins.
     *
     * @return array<string, string>
     *
     * @throws RuntimeException When Git configuration cannot be read.
     */
    private function readTransportConfig(): array
    {
        $result = $this->execute(
            'config',
            '--null',
            '--get-regexp',
            '^protocol(\.(file|https|ssh))?\.allow$',
        );

        if ($result['exitCode'] === 1 && $result['error'] === '') {
            return [];
        }

        if ($result['exitCode'] !== 0) {
            throw $this->commandFailed($result['exitCode'], $result['error']);
        }

        // NUL separates entries. A newline separates a key from its value.
        $config = [];

        foreach (explode("\0", rtrim($result['output'], "\0")) as $entry) {
            [$key, $value] = array_pad(explode("\n", $entry, 2), 2, '');
            $config[$key] = $value;
        }

        return $config;
    }

    /**
     * Executes a Git command and captures its output and exit code.
     *
     * The caller is responsible for interpreting the exit code.
     *
     * @return array{exitCode: int, output: string, error: string}
     *
     * @throws RuntimeException When the process cannot be started
     *                          or its output cannot be read.
     */
    private function execute(string ...$arguments): array
    {
        $environment = ($arguments[0] ?? null) === 'fetch'
            ? $this->buildFetchEnvironment()
            : null;

        $stderr = tmpfile();

        if ($stderr === false) {
            throw new RuntimeException(
                'Unable to create the Git error stream.',
            );
        }

        try {
            $process = proc_open(
                ['git', ...$arguments],
                [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => $stderr,
                ],
                $pipes,
                $this->directory,
                $environment,
            );

            if (!is_resource($process)) {
                throw new RuntimeException(
                    'Unable to start the Git process.',
                );
            }

            fclose($pipes[0]);

            $output = stream_get_contents($pipes[1]);

            fclose($pipes[1]);

            $exitCode = proc_close($process);

            if ($output === false) {
                throw new RuntimeException(
                    'Unable to read the Git command output.',
                );
            }

            if (!rewind($stderr)) {
                throw new RuntimeException(
                    'Unable to rewind the Git error stream.',
                );
            }

            $error = stream_get_contents($stderr);

            if ($error === false) {
                throw new RuntimeException(
                    'Unable to read the Git error stream.',
                );
            }

            return [
                'exitCode' => $exitCode,
                'output' => $output,
                'error' => trim($error),
            ];
        } finally {
            fclose($stderr);
        }
    }

    /**
     * Executes a Git command whose exit code represents a boolean result.
     *
     * An exit code of zero indicates success, while an exit code of one
     * indicates a negative result. Other exit codes represent failures.
     *
     * Only use this method for Git commands following this convention.
     *
     * @throws RuntimeException When Git cannot evaluate the predicate.
     */
    private function runPredicate(string ...$arguments): bool
    {
        $result = $this->execute(...$arguments);

        return match ($result['exitCode']) {
            0 => true,
            1 => false,
            default => throw $this->commandFailed(
                exitCode: $result['exitCode'],
                error: $result['error'],
            ),
        };
    }

    /**
     * Creates an exception describing a failed Git command.
     */
    private function commandFailed(
        int $exitCode,
        string $error,
    ): RuntimeException {
        return new RuntimeException(
            'Git command failed: ' . $error,
            $exitCode,
        );
    }
}
