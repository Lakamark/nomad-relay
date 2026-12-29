<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Http;

use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonProcessRunner;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Exercise the distributed HTTP entry point in an isolated application.
 * CLI simulations check routing and PHP status. Loopback requests verify
 * the actual headers, error body, HEAD semantics and server-side logging.
 */
final class HttpEntryPointTest extends TestCase
{
    private const string ERROR_JSON = '{"error":"Internal server error"}';
    private const string PRIVATE_VALUE = 'private-audit-value';

    private SkeletonWorkspace $workspace;
    private SkeletonProcessRunner $runner;

    /** Prepare a fresh application with the installed Skeleton dependencies. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = new SkeletonWorkspace();
        $this->workspace->prepare();
        $this->workspace->prepareAutoloader();
        $this->workspace->copy('public/index.php');
        $this->runner = new SkeletonProcessRunner($this->workspace);
    }

    /** Remove configuration fixtures, process output and temporary logs. */
    protected function tearDown(): void
    {
        try {
            $this->workspace->remove();
        } finally {
            parent::tearDown();
        }
    }

    /** A missing required key must produce a handled 500 and a generic JSON body. */
    public function testReturnsGenericJsonErrorWhenBootstrapConfigurationFails(): void
    {
        $this->requireMissingKey();

        $body = $this->simulateRequest(500);

        $this->assertJsonStringEqualsJsonString(self::ERROR_JSON, $body);
    }

    /** Verify the status and JSON body for each module activation state. */
    #[DataProvider('moduleActivationProvider')]
    public function testHttpEntryPointUsesSharedModuleConfiguration(
        bool $enabled,
        int $expectedStatus,
        string $expectedResponse,
    ): void {
        $this->workspace->configureStatusModule($enabled);

        $body = $this->simulateRequest($expectedStatus, expectQuiet: true);

        $this->assertJsonStringEqualsJsonString($expectedResponse, $body);
    }

    /**
     * Supply the public contract for enabled and disabled status routes.
     *
     * @return iterable<string, array{bool, int, string}>
     */
    public static function moduleActivationProvider(): iterable
    {
        yield 'enabled status module' => [true, 200, '{"status":"ok"}'];
        yield 'disabled status module' => [false, 404, '{"error":"Not found"}'];
    }

    /** Check each additional configuration failure using the real entry point. */
    #[DataProvider('invalidConfigurationProvider')]
    public function testRejectsInvalidBootstrapConfiguration(
        string $configuration,
        ?string $local,
    ): void {
        $this->workspace->configureStatusModule(true);
        $this->workspace->writeEnvironmentConfiguration($configuration);
        $this->workspace->writeEnvironmentFiles(local: $local);

        $body = $this->simulateRequest(500);

        $this->assertStringNotContainsString(self::PRIVATE_VALUE, $body);
        $this->assertJsonStringEqualsJsonString(self::ERROR_JSON, $body);
    }

    /**
     * Supply PHP configuration and optional dotenv source for distinct failures.
     *
     * @return iterable<string, array{string, string|null}>
     */
    public static function invalidConfigurationProvider(): iterable
    {
        $valid = '<?php return new \NomadRelay\Configuration\EnvironmentKeys();';

        yield 'malformed dotenv file' => [$valid, 'APP_NAME ' . self::PRIVATE_VALUE . "\n"];
        yield 'undeclared key' => [$valid, 'UNKNOWN_APPLICATION_KEY=' . self::PRIVATE_VALUE . "\n"];
        yield 'wrong configuration return type' => ['<?php return [];', null];
    }

    /** Check the actual HTTP status and media type independently of the CLI fixture. */
    public function testSendsJsonBootstrapFailureOverHttp(): void
    {
        $this->requireMissingKey();
        $response = $this->request('GET');

        $this->assertSame(500, $response['status']);
        $this->assertMatchesRegularExpression(
            '~^application/json(?:\s*;|$)~i',
            $response['headers']['content-type'] ?? '',
        );
        $this->assertJsonStringEqualsJsonString(self::ERROR_JSON, $response['body']);
    }

    /**
     * Verify that clients and intermediaries must not store
     * HTTP bootstrap failure responses.
     */
    public function testPreventsCachingBootstrapFailures(): void
    {
        $this->requireMissingKey();

        $response = $this->request('GET');

        $this->assertSame(500, $response['status']);

        $this->assertMatchesRegularExpression(
            '/(?:^|,)\s*no-store\s*(?:,|$)/i',
            $response['headers']['cache-control'] ?? '',
        );
    }

    /**
     * Verify that bootstrap diagnostics remain private even when
     * PHP error display is explicitly enabled.
     */
    public function testDoesNotExposeBootstrapDetailsToHttpClients(): void
    {
        $this->configureUnknownKey();

        $response = $this->request('GET');

        $privateDetails = [
            self::PRIVATE_VALUE,
            'UNKNOWN_APPLICATION_KEY',
            '.env.local',
            $this->workspace->directory,
            'Stack trace',
            'Fatal error',
            'InvalidEnvironmentKeyException',
        ];

        foreach ($privateDetails as $detail) {
            $this->assertStringNotContainsString(
                $detail,
                $response['raw'],
            );
        }

        $this->assertSame(500, $response['status']);

        $this->assertJsonStringEqualsJsonString(
            self::ERROR_JSON,
            $response['body'],
        );
    }

    /**
     * Verify that bootstrap failures are logged without exposing
     * private environment values or uncaught exceptions.
     */
    public function testLogsBootstrapFailureWithoutLeakingPrivateValues(): void
    {
        $this->configureUnknownKey();

        $response = $this->request('GET');

        $this->assertSame(500, $response['status']);

        $path = $this->workspace->directory . '/php-errors.log';

        $this->assertFileExists($path);

        $log = file_get_contents($path);

        $this->assertIsString($log);

        $this->assertMatchesRegularExpression(
            '/bootstrap|InvalidEnvironmentKeyException/i',
            $log,
        );

        $this->assertStringNotContainsString(self::PRIVATE_VALUE, $log);
        $this->assertStringNotContainsString('Uncaught', $log);
    }

    /** HEAD must report the same failure status without sending a body. */
    public function testOmitsBootstrapFailureBodyForHead(): void
    {
        $this->requireMissingKey();
        $response = $this->request('HEAD');

        $this->assertSame(500, $response['status']);
        $this->assertSame('', $response['body']);
    }

    /** Trigger validation before the application runtime becomes available. */
    private function requireMissingKey(): void
    {
        $this->workspace->configureStatusModule(true);
        $this->workspace->writeEnvironmentConfiguration(<<<'PHP'
            <?php

            declare(strict_types=1);

            use NomadRelay\Configuration\EnvironmentKeys;

            return new EnvironmentKeys(required: ['AUDIT_MISSING_KEY'], optional: []);
            PHP);
    }

    /** Check process termination independently of the status recorded by PHP. */
    private function simulateRequest(int $expectedStatus, bool $expectQuiet = false): string
    {
        $result = $this->runner->run(
            dirname(__DIR__) . '/Fixtures/Http/EntryPointRunner.php',
            [$this->workspace->directory],
            environment: [],
        );

        $this->assertSame(0, $result['exitCode'], $result['stderr']);

        if ($expectQuiet) {
            $this->assertSame('', $result['stderr']);
        }

        $path = $this->workspace->directory . '/http-status.txt';
        $this->assertSame(
            (string) $expectedStatus,
            file_get_contents($path),
            'Unexpected HTTP status recorded by the entry point.',
        );

        return $result['stdout'];
    }

    /**
     * Trigger an unknown environment key error using a recognizable
     * private value to detect accidental disclosure.
     */
    private function configureUnknownKey(): void
    {
        $this->workspace->configureStatusModule(true);

        $this->workspace->writeEnvironmentFiles(
            local: 'UNKNOWN_APPLICATION_KEY=' . self::PRIVATE_VALUE . "\n",
        );
    }

    /**
     * Request /api/status through PHP's local server and parse the wire response.
     *
     * @param 'GET'|'HEAD' $method HTTP request method.
     * @return array{status: int, headers: array<string, string>, body: string, raw: string}
     */
    private function request(string $method): array
    {
        $result = $this->runner->run(
            dirname(__DIR__) . '/Fixtures/Http/HttpServerRunner.php',
            [$method],
            environment: [],
        );

        $this->assertSame(0, $result['exitCode'], $result['stderr']);
        $parts = explode("\r\n\r\n", $result['stdout'], 2);
        $this->assertCount(2, $parts, 'Missing HTTP header separator.');

        [$head, $body] = $parts;
        $lines = explode("\r\n", $head);
        $status = array_shift($lines);
        $this->assertSame(1, preg_match('~^HTTP/1\.[01] ([0-9]{3})\b~', $status, $matches));

        $headers = [];

        foreach ($lines as $line) {
            [$name, $value] = explode(':', $line, 2);
            $name = strtolower($name);
            $headers[$name] = isset($headers[$name]) ? $headers[$name] . ', ' . trim($value) : trim($value);
        }

        return [
            'status' => (int) $matches[1],
            'headers' => $headers,
            'body' => $body,
            'raw' => $result['stdout'],
        ];
    }
}
