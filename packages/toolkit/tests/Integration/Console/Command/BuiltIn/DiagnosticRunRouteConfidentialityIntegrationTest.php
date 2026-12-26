<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Toolkit\Tests\Support\Diagnostic\DiagnosticCommandIntegrationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Checks that route diagnostics omit sensitive details at every tested verbosity.
 */
final class DiagnosticRunRouteConfidentialityIntegrationTest extends DiagnosticCommandIntegrationTestCase
{
    /**
     * Verifies that route conflict diagnostics never disclose
     * sensitive route names or paths, even in debug mode.
     */
    #[DataProvider('routeDiagnosticVerbosityProvider')]
    public function testProtectsSensitiveRouteInformation(
        ?string $verbosityOption,
        int $expectedVerbosity,
    ): void {
        $routeName = 'internal.administration.credentials';
        $routePath = '/private/administration/credentials/{secretToken}';

        $runtime = $this->bootRuntime([
            $this->createRoute(
                $routeName,
                $routePath,
                ['GET'],
            ),
            $this->createRoute(
                $routeName,
                $routePath,
                ['GET'],
            ),
        ]);

        $result = $this->runRouteDiagnosticCommand(
            $runtime,
            $verbosityOption,
        );

        $output = $result['output'];

        $this->assertSame(
            $expectedVerbosity,
            $result['verbosity'],
        );

        $this->assertSame(
            Command::FAILURE,
            $result['statusCode'],
        );

        $this->assertStringContainsString(
            'route.duplicate_name',
            $output,
        );

        $this->assertStringContainsString(
            'route.method_overlap',
            $output,
        );

        $this->assertStringContainsString(
            'Duplicate route name detected.',
            $output,
        );

        $this->assertStringContainsString(
            'Overlapping route methods detected.',
            $output,
        );

        $this->assertStringNotContainsString(
            $routeName,
            $output,
        );

        $this->assertStringNotContainsString(
            $routePath,
            $output,
        );

        $this->assertStringNotContainsString(
            'internal.administration',
            $output,
        );

        $this->assertStringNotContainsString(
            '/private/',
            $output,
        );

        $this->assertStringNotContainsString(
            'credentials',
            $output,
        );

        $this->assertStringNotContainsString(
            'secretToken',
            $output,
        );

        $this->assertStringNotContainsString(
            'Diagnostic execution failed.',
            $output,
        );
    }

    /**
     * Provides console verbosity options and their expected
     * effective Symfony Console verbosity levels.
     *
     * @return iterable<string, array{string|null, int}>
     */
    public static function routeDiagnosticVerbosityProvider(): iterable
    {
        yield 'normal verbosity' => [
            null,
            OutputInterface::VERBOSITY_NORMAL,
        ];

        yield 'verbose mode' => [
            '-v',
            OutputInterface::VERBOSITY_VERBOSE,
        ];

        yield 'very verbose mode' => [
            '-vv',
            OutputInterface::VERBOSITY_VERY_VERBOSE,
        ];

        yield 'debug mode' => [
            '-vvv',
            OutputInterface::VERBOSITY_DEBUG,
        ];
    }
}
