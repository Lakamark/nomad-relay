# Use the application console

Run commands from the directory containing `composer.json`. The
[relay](../relay) executable loads [bootstrap/console.php](../bootstrap/console.php).
It uses the same module registry and router as the HTTP application.



Run `php relay` to list commands. On Unix systems with executable permissions,
you can also run `./relay`.

| Command | Purpose |
| --- | --- |
| `php relay module:list` | Inspect registered modules, origins and activation states |
| `php relay route:list` | Inspect route names, methods and paths |
| `php relay diagnostic:run` | Check for route conflicts |
| `php relay help make:module` | Review module options and arguments |
| `php relay help make:controller` | Review controller options and arguments |


Use `php relay list --raw` for a compact list or `php relay --version`
to print the application name and version. The default version label
`dev` also appears after a production installation.

## Add an application command

Replace the contents of [config/console.php](../config/console.php) in a
fresh application with this example. If you have existing commands, keep
their instances in the returned list.

```php
<?php

declare(strict_types=1);

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

$command = new Command('app:hello');
$command->setDescription('Prints a greeting.');
$command->setCode(static function (InputInterface $input, OutputInterface $output): int {
    $output->writeln('Hello from NomadRelay!');

    return Command::SUCCESS;
});

return [$command];
```

```sh
php relay app:hello
php relay list --raw
```

Expect `Hello from NomadRelay!` and exit code 0. The list includes
`app:hello` alongside the Core and Toolkit commands. For larger commands,
put the implementation under `src/Console/` in the `App\Console` namespace
and return its instance from the same configuration file.

## Generate application files

See [modules and controllers](modules.md) for working examples. Both
generators support `--dry-run`. Use `php relay help make:module` or
`php relay help make:controller` to inspect the installed options.

## Diagnose startup failures

A handled environment configuration failure can stop the console before
command selection. Check standard error and the exit code. For example,
an undeclared key in `.env.local` produces a message like this one.

```text
[ERROR] Unknown environment variable "UNKNOWN_APPLICATION_KEY" in ".env.local".
```

Declare the key in [config/environment.php](../config/environment.php)
or remove it from the file, then retry. These failures exit with code 1.
See the [configuration guide](configuration.md) for precedence and validation.
