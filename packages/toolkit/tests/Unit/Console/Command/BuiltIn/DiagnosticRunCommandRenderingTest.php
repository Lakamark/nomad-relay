<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console\Command\BuiltIn;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the rendering of diagnostic results produced by
 * multiple application diagnostics.
 */
final class DiagnosticRunCommandRenderingTest extends TestBase
{
    /**
     * Verifies that all diagnostic results are displayed in their
     * original order, including duplicates and results following
     * an error, while inspecting each diagnostic exactly once.
     *
     * @param list<list<DiagnosticResult>> $groups
     * @param list<DiagnosticResult> $expectedResults
     */
    #[DataProvider('multipleDiagnosticResultsProvider')]
    public function testDisplaysMultipleDiagnosticResults(
        array $groups,
        array $expectedResults,
    ): void {
        $diagnostics = [];

        foreach ($groups as $results) {
            $diagnostics[] = $results === []
                ? FakeDiagnostic::empty()
                : FakeDiagnostic::withResults(...$results);
        }

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: $diagnostics,
        );

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run([]);
        $output = $result->getOutput();

        foreach ($diagnostics as $diagnostic) {
            $this->assertSame(1, $diagnostic->inspectionCount());
        }

        $this->assertStringNotContainsString(
            'No diagnostics registered.',
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostic results.',
            $output,
        );

        $this->assertRenderedResults($expectedResults, $output);
    }

    /**
     * Provides diagnostic groups and their expected display order.
     *
     * @return iterable<string, array{
     *     list<list<DiagnosticResult>>,
     *     list<DiagnosticResult>
     * }>
     */
    public static function multipleDiagnosticResultsProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();
        $anotherWarning = DiagnosticResultFixture::cacheOutdated();
        $anotherError = DiagnosticResultFixture::configurationInvalid();

        yield 'all severity levels from one diagnostic' => [
            [[$success, $info, $warning, $error]],
            [$success, $info, $warning, $error],
        ];

        yield 'all severity levels from separate diagnostics' => [
            [[$success], [$info], [$warning], [$error]],
            [$success, $info, $warning, $error],
        ];

        yield 'reverse severity order' => [
            [[$error], [$warning], [$info], [$success]],
            [$error, $warning, $info, $success],
        ];

        yield 'multiple results per diagnostic' => [
            [[$success, $warning], [$info, $error]],
            [$success, $warning, $info, $error],
        ];

        yield 'silent diagnostic between producing diagnostics' => [
            [[$success], [], [$warning]],
            [$success, $warning],
        ];

        yield 'silent diagnostics surrounding results' => [
            [[], [$info, $warning], []],
            [$info, $warning],
        ];

        yield 'consecutive duplicate instances' => [
            [[$warning, $warning, $warning]],
            [$warning, $warning, $warning],
        ];

        yield 'duplicate instances across diagnostics' => [
            [[$success], [$success], [$success]],
            [$success, $success, $success],
        ];

        yield 'non-consecutive duplicate instances' => [
            [[$warning], [$success], [$warning]],
            [$warning, $success, $warning],
        ];

        yield 'different warnings preserve insertion order' => [
            [[$anotherWarning], [$warning]],
            [$anotherWarning, $warning],
        ];

        yield 'different errors preserve insertion order' => [
            [[$anotherError], [$error]],
            [$anotherError, $error],
        ];

        yield 'results following an error in the same diagnostic' => [
            [[$error, $success, $info]],
            [$error, $success, $info],
        ];

        yield 'diagnostics following an error are still executed' => [
            [[$error], [$success], [$warning]],
            [$error, $success, $warning],
        ];

        yield 'multiple errors with intermediate results' => [
            [[$error], [$info, $success], [$anotherError]],
            [$error, $info, $success, $anotherError],
        ];

        yield 'mixed results with duplicates and silent diagnostics' => [
            [[$warning, $error], [], [$success, $warning], [$info]],
            [$warning, $error, $success, $warning, $info],
        ];
    }

    /**
     * Verifies the exact sequence of rendered diagnostic rows,
     * independently of table padding and column widths.
     *
     * @param list<DiagnosticResult> $expectedResults
     */
    private function assertRenderedResults(
        array $expectedResults,
        string $output,
    ): void {
        $expectedRows = [];

        foreach ($expectedResults as $result) {
            $expectedRows[] = [
                strtoupper($result->severity->value),
                $result->code,
                $result->message,
            ];
        }

        preg_match_all(
            '/^\h*(SUCCESS|INFO|WARNING|ERROR)\h+(\S+)\h+(.+?)\h*\r?$/m',
            $output,
            $matches,
            PREG_SET_ORDER,
        );

        $actualRows = [];

        foreach ($matches as $match) {
            $actualRows[] = [
                $match[1],
                $match[2],
                $match[3],
            ];
        }

        $this->assertSame($expectedRows, $actualRows);
    }

    /**
     * Verifies that Symfony Console formatting tags supplied by
     * community diagnostics are displayed literally without being
     * interpreted as console formatting instructions.
     */
    #[DataProvider('consoleFormattingMessageProvider')]
    public function testDisplaysFormattingTagsLiterally(
        string $message,
    ): void {
        $diagnosticResult = DiagnosticResult::info(
            code: 'community.service.status',
            message: $message,
        );

        $diagnostic = FakeDiagnostic::withResults($diagnosticResult);

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [$diagnostic],
        );

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run([]);
        $output = $result->getOutput();

        $this->assertSame(1, $diagnostic->inspectionCount());

        $this->assertStringContainsString(
            $diagnosticResult->code,
            $output,
        );

        $this->assertStringContainsString(
            $message,
            $output,
        );

        $this->assertSame(
            $message,
            $diagnosticResult->message,
        );
    }

    /**
     * Verifies that terminal escape sequences and control characters
     * cannot alter the console presentation of diagnostic messages.
     */
    #[DataProvider('terminalControlMessageProvider')]
    public function testSanitizesTerminalControlCharacters(
        string $message,
        string $expectedMessage,
    ): void {
        $diagnosticResult = DiagnosticResult::info(
            code: 'community.service.status',
            message: $message,
        );

        $diagnostic = FakeDiagnostic::withResults($diagnosticResult);

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [$diagnostic],
        );

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run([]);
        $output = $result->getOutput();

        $this->assertSame(1, $diagnostic->inspectionCount());

        $this->assertStringContainsString(
            $expectedMessage,
            $output,
        );

        $this->assertStringNotContainsString(
            "\x1B",
            $output,
        );

        $this->assertSame(
            $message,
            $diagnosticResult->message,
        );
    }

    /**
     * Provides diagnostic messages containing console formatting
     * tags, nested styles and ordinary angle brackets.
     *
     * @return iterable<string, array{string}>
     */
    public static function consoleFormattingMessageProvider(): iterable
    {
        yield 'error style' => [
            '<error>Service unavailable</error>',
        ];

        yield 'information style' => [
            '<info>Service available</info>',
        ];

        yield 'comment style' => [
            '<comment>Cache expired</comment>',
        ];

        yield 'question style' => [
            '<question>Continue?</question>',
        ];

        yield 'foreground color' => [
            '<fg=red>Critical failure</>',
        ];

        yield 'background color' => [
            '<bg=yellow>Warning</>',
        ];

        yield 'combined colors' => [
            '<fg=white;bg=red>Failure</>',
        ];

        yield 'bold formatting' => [
            '<options=bold>Important</>',
        ];

        yield 'underline formatting' => [
            '<options=underscore>Notice</>',
        ];

        yield 'nested formatting tags' => [
            '<info>Cache <error>expired</error></info>',
        ];

        yield 'multiple formatting tags' => [
            '<info>Ready</info> <error>Failed</error>',
        ];

        yield 'embedded formatting tags' => [
            'Service <error>offline</error> today.',
        ];

        yield 'unclosed formatting tag' => [
            '<error>Incomplete message',
        ];

        yield 'standalone closing tag' => [
            'Unexpected closing tag </>',
        ];

        yield 'unknown formatting tag' => [
            '<community>Custom message</community>',
        ];

        yield 'ordinary comparison operators' => [
            'Temperature < 10 and humidity > 80.',
        ];

        yield 'HTML-like message' => [
            '<strong>Service unavailable</strong>',
        ];

        yield 'plain message without formatting' => [
            'Service is available.',
        ];
    }

    /**
     * Provides terminal escape sequences, control characters
     * and legitimate Unicode diagnostic messages.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function terminalControlMessageProvider(): iterable
    {
        yield 'ANSI foreground color' => [
            "\x1B[31mService unavailable\x1B[0m",
            'Service unavailable',
        ];

        yield 'ANSI background color' => [
            "\x1B[43mCache expired\x1B[0m",
            'Cache expired',
        ];

        yield 'ANSI bold style' => [
            "\x1B[1mImportant message\x1B[0m",
            'Important message',
        ];

        yield 'ANSI combined styles' => [
            "\x1B[1;31mCritical failure\x1B[0m",
            'Critical failure',
        ];

        yield 'ANSI clear screen' => [
            "Service\x1B[2J unavailable",
            'Service unavailable',
        ];

        yield 'ANSI clear line' => [
            "Service\x1B[2K unavailable",
            'Service unavailable',
        ];

        yield 'ANSI cursor movement' => [
            "Service\x1B[5A unavailable",
            'Service unavailable',
        ];

        yield 'ANSI cursor positioning' => [
            "Service\x1B[10;20H unavailable",
            'Service unavailable',
        ];

        yield 'ANSI terminal title' => [
            "Service\x1B]0;Unexpected title\x07 unavailable",
            'Service unavailable',
        ];

        yield 'embedded newline' => [
            "Service\nunavailable",
            'Service unavailable',
        ];

        yield 'embedded carriage return' => [
            "Service\runavailable",
            'Service unavailable',
        ];

        yield 'Windows line ending' => [
            "Service\r\nunavailable",
            'Service unavailable',
        ];

        yield 'embedded tab' => [
            "Service\tunavailable",
            'Service unavailable',
        ];

        yield 'embedded null byte' => [
            "Service\0unavailable",
            'Service unavailable',
        ];

        yield 'embedded backspace' => [
            "Service\x08unavailable",
            'Service unavailable',
        ];

        yield 'embedded bell' => [
            "Service\x07unavailable",
            'Service unavailable',
        ];

        yield 'embedded vertical tab' => [
            "Service\x0Bunavailable",
            'Service unavailable',
        ];

        yield 'embedded form feed' => [
            "Service\x0Cunavailable",
            'Service unavailable',
        ];

        yield 'embedded delete character' => [
            "Service\x7Funavailable",
            'Service unavailable',
        ];

        yield 'mixed control characters' => [
            "Service\t\r\n\x00unavailable",
            'Service unavailable',
        ];

        yield 'ANSI formatting and newline' => [
            "\x1B[31mService\x1B[0m\nunavailable",
            'Service unavailable',
        ];

        yield 'preserve accented characters' => [
            'Température élevée à Montréal.',
            'Température élevée à Montréal.',
        ];

        yield 'preserve Unicode symbols' => [
            'Température : 23 °C',
            'Température : 23 °C',
        ];

        yield 'preserve ordinary message' => [
            'Weather service is available.',
            'Weather service is available.',
        ];
    }
}
