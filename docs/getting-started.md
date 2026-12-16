# One service, two entry points

Build a small dashboard application that answers `GET /api/greeting` and
runs `app:greet`. Both entry points use the same service configuration.
Each invocation starts a separate PHP process.

## 1. Install Core from Packagist

Create an empty directory named `dashboard`. Save this as
`dashboard/composer.json` so Composer can load your application classes.

```json
{
    "name": "example/dashboard",
    "type": "project",
    "require": { "php": "^8.4.1" },
    "autoload": { "psr-4": { "App\\": "src/" } }
}
```

Run these commands from `dashboard`.

```sh
composer require lakamark/nomad-relay-core:0.1.0-alpha.1
composer check-platform-reqs --no-dev
```

Create the parent directories for each file below. All paths are relative
to `dashboard`. To work against a [local checkout](installation.md#use-a-local-checkout),
follow that installation method instead and continue with step 2.

## 2. Define the greeting

Save `src/Services/GreetingService.php`.

```php
<?php

declare(strict_types=1);

namespace App\Services;

final readonly class GreetingService
{
    public function __construct(
        private string $applicationName,
    ) {
    }

    public function greet(string $name): string
    {
        return sprintf(
            'Hello %s, welcome to %s!',
            $name,
            $this->applicationName,
        );
    }
}
```

The constructor needs a string that PHP-DI cannot infer. Supply it in
`bootstrap/container.php`. This file returns a container to the caller.

```php
<?php

declare(strict_types=1);

use App\Services\GreetingService;
use NomadRelay\Container\ContainerFactory;

use function DI\autowire;

require_once dirname(__DIR__) . '/vendor/autoload.php';

return new ContainerFactory()->create([
    GreetingService::class => autowire()
        ->constructorParameter('applicationName', 'NomadeHome'),
]);
```

## 3. Expose a module route

Save `src/Modules/GreetingModule.php`. The route uses a fixed name for
the first request so the response is easy to check.

```php
<?php

declare(strict_types=1);

namespace App\Modules;

use App\Services\GreetingService;
use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Modules\AbstractHttpModule;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class GreetingModule extends AbstractHttpModule
{
    public function __construct(
        private readonly GreetingService $greeting,
    ) {
    }

    #[Route('app.greeting.index', '/api/greeting', ['GET'])]
    public function index(Request $request): Response
    {
        return new Response(
            $this->greeting->greet('Alex'),
        );
    }
}
```

Save `bin/http.php`. Registration makes the module known to the registry.
Enabling it selects it for the next application assembly.

```php
<?php

declare(strict_types=1);

use App\Modules\GreetingModule;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use Psr\Http\Message\ServerRequestFactoryInterface;

$container = require dirname(__DIR__) . '/bootstrap/container.php';

$registry = $container->get(ModuleRegistry::class);

$registry->register(
    new ModuleDefinition(
        id: 'app.greeting',
        moduleClass: GreetingModule::class,
        origin: ModuleOrigin::Community,
    ),
);

$registry->enable('app.greeting');

$application = $container
    ->get(ApplicationFactory::class)
    ->create($registry);

$request = $container
    ->get(ServerRequestFactoryInterface::class)
    ->createServerRequest('GET', '/api/greeting');

$response = $application->handle($request);

$status = $response->getStatusCode();
$body = (string) $response->getBody();

printf("HTTP status: %d\n", $status);
printf("Response: %s\n", $body);

if ($status !== 200) {
    throw new RuntimeException('Unexpected HTTP status.');
}

if ($body !== 'Hello Alex, welcome to NomadeHome!') {
    throw new RuntimeException('Unexpected response body.');
}

printf(
    "Peak memory: %.2f MiB\n",
    memory_get_peak_usage(true) / 1024 / 1024,
);

echo "HTTP module smoke test passed.\n";
```

Run `php bin/http.php`. Expect HTTP status `200` and
`Hello Alex, welcome to NomadeHome!`. This script sends an
in-process request. It also exits with an exception on an unexpected result.

## 4. Use the service from a command

Save `src/Command/GreetingCommand.php`.

```php
<?php

declare(strict_types=1);

namespace App\Command;

use App\Services\GreetingService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:greet',
    description: 'Displays a personalized greeting.',
)]
final class GreetingCommand extends Command
{
    public function __construct(
        private readonly GreetingService $greeting,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'name',
            InputArgument::REQUIRED,
            'The name of the person to greet.',
        );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $output->writeln(
            $this->greeting->greet($input->getArgument('name')),
        );

        return Command::SUCCESS;
    }
}
```

Save `bin/console.php`. The console only needs the command and its
dependencies. It can run without registering the HTTP module.

```php
<?php

declare(strict_types=1);

use App\Command\GreetingCommand;
use NomadRelay\Console\ConsoleFactory;

$container = require dirname(__DIR__) . '/bootstrap/container.php';

$console = $container->get(ConsoleFactory::class)->create(
    name: 'NomadeHome',
    version: '0.1.0',
    commands: [$container->get(GreetingCommand::class)],
);

$console->setAutoExit(false);
exit($console->run());
```

```sh
php bin/console.php list
php bin/console.php app:greet Lily
```

The list includes `app:greet`. The second command prints
`Hello Lily, welcome to NomadeHome!` and exits with code zero.

## Check your wiring

See [troubleshooting](troubleshooting.md) for checks by symptom.

| Symptom | Check |
| --- | --- |
| Composer cannot find the path repository | Resolve the relative path from the dashboard directory. |
| Class not found | Match the class name, case and PSR-4 directory. Run `composer dump-autoload` after changing mappings. |
| Missing constructor argument | Check the parameter name `applicationName` in the shared bootstrap. |
| HTTP 404 | Check the enabled ID, request path and registration order before calling `create()`. |
| HTTP 500 | [Supply a logger](architecture/container.md) and inspect the exception context. |

Next, [read a route parameter](architecture/routing.md) or
[generate a new module](architecture/generator.md).
