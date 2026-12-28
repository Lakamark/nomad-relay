<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * Verifies loading of real process environment variables.
 *
 * Tests use isolated synthetic environment variables and restore
 * their original values after each execution.
 *
 * No existing application credentials are required.
 */
final class EnvironmentLoaderSystemEnvironmentTest extends EnvironmentLoaderTestCase
{
    /**
     * Original process environment values modified during a test.
     *
     * A false value indicates that the variable did not exist.
     *
     * @var array<string, string|false>
     */
    private array $originalEnvironment = [];

    /**
     * Restore all modified process environment variables before
     * removing temporary application files.
     */
    protected function tearDown(): void
    {
        try {
            $failed = [];

            foreach ($this->originalEnvironment as $name => $value) {
                $assignment = $value === false
                    ? $name
                    : $name . '=' . $value;

                if (!putenv($assignment)) {
                    $failed[] = $name;
                }
            }

            $this->originalEnvironment = [];

            if ($failed !== []) {
                throw new RuntimeException(
                    'Unable to restore temporary environment variables.'
                );
            }
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Ensure registered process environment variables are loaded
     * when no explicit system environment is supplied.
     */
    #[DataProvider('validProcessEnvironmentValues')]
    public function testLoadsRealSystemEnvironmentVariable(
        string $value,
    ): void {
        $name = $this->createVariableName();

        $this->setEnvironmentVariable($name, $value);

        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertArrayHasKey($name, $environment);
        $this->assertSame($value, $environment[$name]);
    }

    /**
     * Ensure an explicitly supplied null environment enables
     * real process environment discovery.
     */
    public function testExplicitNullLoadsRealSystemEnvironment(): void
    {
        $name = $this->createVariableName();

        $this->setEnvironmentVariable($name, 'system-value');

        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: null,
        );

        $this->assertArrayHasKey($name, $environment);
        $this->assertSame('system-value', $environment[$name]);
    }

    /**
     * Ensure real process environment variables can satisfy
     * required application registrations.
     */
    public function testRealSystemVariableSatisfiesRequiredKey(): void
    {
        $name = $this->createVariableName();

        $this->setEnvironmentVariable($name, 'required-value');

        $keys = new EnvironmentKeys(
            required: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertArrayHasKey($name, $environment);
        $this->assertSame('required-value', $environment[$name]);
    }

    /**
     * Ensure real process variables take precedence over
     * values declared in environment files.
     */
    #[DataProvider('systemEnvironmentPrecedenceCases')]
    public function testRealSystemVariablesOverrideEnvironmentFiles(
        ?string $defaultValue,
        ?string $localValue,
        string $systemValue,
    ): void {
        $name = $this->createVariableName();

        if ($defaultValue !== null) {
            $this->writeEnvironmentFile(
                '.env',
                $name . '=' . $defaultValue
            );
        }

        if ($localValue !== null) {
            $this->writeEnvironmentFile(
                '.env.local',
                $name . '=' . $localValue
            );
        }

        $this->setEnvironmentVariable($name, $systemValue);

        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertSame(
            $systemValue,
            $environment[$name]
        );
    }

    /**
     * Ensure an explicitly empty environment disables discovery
     * of real process environment variables.
     */
    public function testExplicitEmptyEnvironmentDisablesSystemDiscovery(): void
    {
        $name = $this->createVariableName();

        $this->setEnvironmentVariable($name, 'system-value');

        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame([], $environment);
    }

    /**
     * Ensure explicit environment values replace real system
     * environment discovery entirely.
     */
    public function testExplicitEnvironmentOverridesRealSystemEnvironment(): void
    {
        $name = $this->createVariableName();

        $this->setEnvironmentVariable($name, 'system-value');

        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                $name => 'explicit-value',
            ],
        );

        $this->assertSame(
            [$name => 'explicit-value'],
            $environment
        );
    }

    /**
     * Ensure real system variables are not implicitly merged
     * with explicitly supplied environment arrays.
     */
    public function testExplicitEnvironmentDoesNotMergeRealSystemVariables(): void
    {
        $first = $this->createVariableName();
        $second = $this->createVariableName();

        $this->setEnvironmentVariable($first, 'real-value');

        $keys = new EnvironmentKeys(
            optional: [$first, $second],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                $second => 'explicit-value',
            ],
        );

        $this->assertArrayNotHasKey($first, $environment);

        $this->assertSame(
            [$second => 'explicit-value'],
            $environment
        );
    }

    /**
     * Ensure unregistered real process variables are excluded
     * from the resolved application environment.
     */
    public function testIgnoresUnregisteredRealSystemVariable(): void
    {
        $name = $this->createVariableName();

        $this->setEnvironmentVariable(
            $name,
            'synthetic-unregistered-secret'
        );

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertArrayNotHasKey($name, $environment);
    }

    /**
     * Ensure registered and unregistered process variables
     * can coexist without exposing unrelated values.
     */
    public function testFiltersMixedRealSystemVariables(): void
    {
        $allowed = $this->createVariableName();
        $ignored = $this->createVariableName();

        $this->setEnvironmentVariable($allowed, 'allowed-value');
        $this->setEnvironmentVariable($ignored, 'ignored-value');

        $keys = new EnvironmentKeys(
            optional: [$allowed],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertArrayHasKey($allowed, $environment);
        $this->assertSame('allowed-value', $environment[$allowed]);
        $this->assertArrayNotHasKey($ignored, $environment);
    }

    /**
     * Ensure registered process variables that do not exist
     * are not converted into empty strings or false values.
     */
    public function testOmitsMissingOptionalSystemVariable(): void
    {
        $name = $this->createVariableName();

        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertArrayNotHasKey($name, $environment);
    }

    /**
     * Ensure missing optional system variables do not
     * overwrite existing environment file values.
     */
    public function testMissingSystemVariablePreservesDefaultFileValue(): void
    {
        $name = $this->createVariableName();

        $this->writeEnvironmentFile(
            '.env',
            $name . '=default-value'
        );

        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertSame(
            'default-value',
            $environment[$name]
        );
    }

    /**
     * Ensure missing required system variables are rejected
     * when no environment file supplies a value.
     */
    public function testRejectsMissingRequiredSystemVariable(): void
    {
        $name = $this->createVariableName();

        $keys = new EnvironmentKeys(
            required: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Required environment variable "%s" is missing.',
                $name
            )
        );

        $loader->load(
            projectDirectory: $this->directory,
        );
    }

    /**
     * Ensure whitespace-only system values cannot satisfy
     * required application configuration.
     */
    #[DataProvider('blankProcessEnvironmentValues')]
    public function testRejectsBlankRequiredSystemVariable(
        string $value,
    ): void {
        $name = $this->createVariableName();

        $this->writeEnvironmentFile(
            '.env',
            $name . '=valid-file-value'
        );

        $this->setEnvironmentVariable($name, $value);

        $keys = new EnvironmentKeys(
            required: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Required environment variable "%s" must not be blank.',
                $name
            )
        );

        $loader->load(
            projectDirectory: $this->directory,
        );
    }

    /**
     * Ensure loading environment variables never modifies
     * existing process environment values.
     */
    public function testDoesNotModifyRealSystemEnvironment(): void
    {
        $name = $this->createVariableName();

        $this->setEnvironmentVariable($name, 'original-system-value');

        $this->writeEnvironmentFile(
            '.env',
            $name . '=default-value'
        );

        $this->writeEnvironmentFile(
            '.env.local',
            $name . '=local-value'
        );

        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertSame(
            'original-system-value',
            getenv($name, true)
        );
    }

    /**
     * Ensure values loaded from dotenv files are never
     * exported to the actual process environment.
     */
    public function testDoesNotExportFileVariablesToSystemEnvironment(): void
    {
        $name = $this->createVariableName();

        $this->writeEnvironmentFile(
            '.env',
            $name . '=file-value'
        );

        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $this->rememberEnvironmentVariable($name);

        $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertFalse(getenv($name, true));
    }

    /**
     * Ensure a reused loader discovers updated process environment
     * values on every loading operation.
     */
    #[DataProvider('updatedProcessEnvironmentValues')]
    public function testReloadsModifiedProcessEnvironmentVariable(
        string $initial,
        string $updated,
    ): void {
        $name = $this->createVariableName();

        $loader = new EnvironmentLoader(
            new EnvironmentKeys(
                optional: [$name],
            )
        );

        $this->setEnvironmentVariable($name, $initial);

        $first = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->setEnvironmentVariable($name, $updated);

        $second = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertSame($initial, $first[$name]);
        $this->assertSame($updated, $second[$name]);
    }

    /**
     * Ensure a process environment variable removed between
     * loading operations is not retained by the loader.
     */
    public function testDoesNotRetainDeletedProcessEnvironmentVariable(): void
    {
        $name = $this->createVariableName();

        $loader = new EnvironmentLoader(
            new EnvironmentKeys(
                optional: [$name],
            )
        );

        $this->setEnvironmentVariable($name, 'initial-value');

        $first = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertSame('initial-value', $first[$name]);

        $this->assertTrue(putenv($name));

        $second = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertArrayNotHasKey($name, $second);
    }

    /**
     * Ensure switching between real and explicit environments
     * does not retain values from previous loading operations.
     */
    public function testSwitchesBetweenRealAndExplicitEnvironments(): void
    {
        $name = $this->createVariableName();

        $loader = new EnvironmentLoader(
            new EnvironmentKeys(
                optional: [$name],
            )
        );

        $this->setEnvironmentVariable($name, 'real-value');

        $first = $loader->load(
            projectDirectory: $this->directory,
        );

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                $name => 'explicit-value',
            ],
        );

        $third = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $fourth = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertSame('real-value', $first[$name]);
        $this->assertSame('explicit-value', $second[$name]);
        $this->assertSame([], $third);
        $this->assertSame('real-value', $fourth[$name]);
    }

    /**
     * Ensure removing a process environment override restores
     * the current value declared in the environment file.
     */
    public function testRestoresFileValueAfterSystemVariableRemoval(): void
    {
        $name = $this->createVariableName();

        $loader = new EnvironmentLoader(
            new EnvironmentKeys(
                optional: [$name],
            )
        );

        $this->writeEnvironmentFile(
            '.env',
            $name . '=file-value'
        );

        $this->setEnvironmentVariable($name, 'system-value');

        $first = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertSame('system-value', $first[$name]);

        $this->assertTrue(putenv($name));

        $second = $loader->load(
            projectDirectory: $this->directory,
        );

        $this->assertSame('file-value', $second[$name]);
    }

    /**
     * Provide synthetic process environment values that must
     * remain unchanged during environment discovery.
     *
     * @return iterable<string, array{string}>
     */
    public static function validProcessEnvironmentValues(): iterable
    {
        yield 'simple value' => ['NomadeHome'];

        yield 'numeric zero' => ['0'];

        yield 'numeric one' => ['1'];

        yield 'positive integer string' => ['123'];

        yield 'negative integer string' => ['-123'];

        yield 'decimal string' => ['12.50'];

        yield 'true literal' => ['true'];

        yield 'false literal' => ['false'];

        yield 'null literal' => ['null'];

        yield 'enabled switch' => ['on'];

        yield 'disabled switch' => ['off'];

        yield 'internal spaces' => ['Nomade Home'];

        yield 'surrounding whitespace' => ['  NomadeHome  '];

        yield 'consecutive spaces' => ['Nomade  Home'];

        yield 'equals sign' => ['key=value'];

        yield 'multiple equals signs' => ['a=b=c'];

        yield 'special characters' => ['synthetic!@#$%'];

        yield 'literal dollar sign' => ['Dashboard $HOME'];

        yield 'quoted value' => ['"NomadeHome"'];

        yield 'timezone identifier' => ['America/Toronto'];

        yield 'regional locale' => ['fr_CA'];

        yield 'URL value' => ['https://example.test'];

        yield 'Unix filesystem path' => ['/var/www/application'];

        yield 'Windows filesystem path' => [
            'C:\\Applications\\NomadeHome',
        ];
    }

    /**
     * Provide configuration combinations verifying that real
     * process variables have the highest source priority.
     *
     * @return iterable<string, array{
     *     string|null,
     *     string|null,
     *     string
     * }>
     */
    public static function systemEnvironmentPrecedenceCases(): iterable
    {
        yield 'system overrides default' => [
            'default',
            null,
            'system',
        ];

        yield 'system overrides local' => [
            null,
            'local',
            'system',
        ];

        yield 'system overrides both files' => [
            'default',
            'local',
            'system',
        ];

        yield 'system zero overrides both files' => [
            'true',
            'true',
            '0',
        ];

        yield 'system false overrides both files' => [
            'true',
            'true',
            'false',
        ];

        yield 'system overrides empty default' => [
            '',
            null,
            'system',
        ];

        yield 'system overrides empty local' => [
            'default',
            '',
            'system',
        ];

        yield 'system overrides both empty files' => [
            '',
            '',
            'system',
        ];

        yield 'system preserves surrounding whitespace' => [
            'default',
            'local',
            '  system  ',
        ];
    }

    /**
     * Provide whitespace-only process environment values
     * that cannot satisfy required registrations.
     *
     * @return iterable<string, array{string}>
     */
    public static function blankProcessEnvironmentValues(): iterable
    {
        yield 'single space' => [' '];

        yield 'multiple spaces' => ['    '];

        yield 'tab character' => ["\t"];

        yield 'line break' => ["\n"];

        yield 'Windows line break' => ["\r\n"];

        yield 'mixed whitespace' => [" \t\r\n "];
    }

    /**
     * Provide successive process environment values that must
     * be discovered independently on every loading operation.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function updatedProcessEnvironmentValues(): iterable
    {
        yield 'application name' => [
            'NomadRelay',
            'NomadeHome',
        ];

        yield 'environment change' => [
            'production',
            'development',
        ];

        yield 'debug enabled' => [
            'false',
            'true',
        ];

        yield 'debug disabled' => [
            'true',
            'false',
        ];

        yield 'numeric zero' => [
            '1',
            '0',
        ];

        yield 'timezone change' => [
            'UTC',
            'America/Toronto',
        ];

        yield 'locale change' => [
            'en',
            'fr_CA',
        ];

        yield 'sensitive value replacement' => [
            'synthetic-secret-one',
            'synthetic-secret-two',
        ];
    }

    /**
     * Generate a valid environment variable name that does
     * not already exist in the current process.
     */
    private function createVariableName(): string
    {
        do {
            $name = 'NOMADRELAY_TEST_' . strtoupper(
                bin2hex(random_bytes(12))
            );
        } while (getenv($name, true) !== false);

        return $name;
    }

    /**
     * Remember the original process environment value once
     * so it can be restored during test cleanup.
     */
    private function rememberEnvironmentVariable(string $name): void
    {
        if (!array_key_exists($name, $this->originalEnvironment)) {
            $this->originalEnvironment[$name] = getenv($name, true);
        }
    }

    /**
     * Set a temporary process environment variable and verify
     * that PHP can retrieve its exact value.
     *
     * @throws RuntimeException If the variable cannot be set.
     */
    private function setEnvironmentVariable(
        string $name,
        string $value,
    ): void {
        $this->rememberEnvironmentVariable($name);

        if (!putenv($name . '=' . $value)) {
            throw new RuntimeException(
                'Unable to set the temporary environment variable.'
            );
        }

        if (getenv($name, true) !== $value) {
            throw new RuntimeException(
                'The temporary environment value was not preserved.'
            );
        }
    }
}
