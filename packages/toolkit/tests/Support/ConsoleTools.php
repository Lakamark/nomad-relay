<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support;

use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Provides reusable construction tools for console tests.
 *
 * Centralizes the preparation of Symfony Console testers
 * without hiding command execution or assertion behavior.
 *
 * This class is intended exclusively for testing purposes.
 */
final readonly class ConsoleTools
{
    /**
     * Creates a tester for the supplied console command.
     *
     * Interactive input and decorated output are disabled
     * by default to ensure predictable test execution.
     *
     * @param Command $command Command under test.
     *
     * @return CommandTester The configured command tester.
     */
    public function createCommandTester(
        Command $command,
    ): CommandTester {
        return new CommandTester(
            command: $command,
            interactive: false,
            decorated: false,
        );
    }

    /**
     * Creates a tester for the supplied console application.
     *
     * Automatic process termination is disabled to prevent
     * the application from terminating the PHPUnit process.
     *
     * The supplied application instance is modified directly.
     *
     * @param Application $application Application under test.
     *
     * @return ApplicationTester The configured application tester.
     */
    public function createApplicationTester(
        Application $application,
    ): ApplicationTester {
        $application->setAutoExit(false);

        return new ApplicationTester($application);
    }
}
