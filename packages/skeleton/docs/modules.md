# Modules and HTTP routes

Follow the [Weather walkthrough](../README.md#build-your-first-http-module)
for attribute routing. The examples below use different names so they can
coexist with Weather.

## Choose a routing style


Choose one generator variant per module name.

| Command | What it creates |
| --- | --- |
| `php relay make:module Example` | A module without HTTP routes |
| `php relay make:module Example --http` | A module with explicit route definitions and a controller |
| `php relay make:module Example --http --attributes` | A module with controller discovery and an attributed controller |

For explicit routing, inject each additional controller into the module and
yield a `RouteDefinition` for it in `routes()`. The controller generator
leaves the module file unchanged. For attribute routing, use `--attributes`
when generating additional controllers. The `--module` option is required
for `make:controller`.

Modules are registered in declaration order. Use a unique `vendor.module`
identifier and a PHP boolean for `enabled`. Set it to `false` to keep the
module visible in `module:list` while removing its routes. Return `[]` from
the configuration file to run without modules.


## Generate a module without routes

```sh
php relay make:module Reports --dry-run
php relay make:module Reports
```

This creates `src/Modules/Reports/ReportsModule.php`. To enable it, add a
Community entry in [config/modules.php](../config/modules.php) using
`app.reports` and `\App\Modules\Reports\ReportsModule::class`. Check
`php relay module:list` for the new entry. A basic module adds no HTTP route.

## Wire an explicit route

```sh
php relay make:module News --http
php relay make:controller Archive --module=News
```

The generated module already handles `GET /api/news`. To keep that route
and add one for Archive, use this implementation in
`src/Modules/News/NewsModule.php`.

```php
<?php

declare(strict_types=1);

namespace App\Modules\News;

use App\Modules\News\Controller\ArchiveController;
use App\Modules\News\Controller\NewsController;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Routing\RouteDefinition;

/** Provides the news and archive endpoints. */
final readonly class NewsModule implements ModuleInterface, RoutesProviderInterface
{
    /** Receive both request handlers from the application container. */
    public function __construct(
        private NewsController $news,
        private ArchiveController $archive,
    ) {
    }

    /** No additional initialization is required. */
    public function load(): void
    {
    }

    /** @return iterable<RouteDefinition> */
    public function routes(): iterable
    {
        yield new RouteDefinition(
            name: 'news.index',
            path: '/api/news',
            methods: ['GET'],
            handler: $this->news->index(...),
        );

        yield new RouteDefinition(
            name: 'news.archive.index',
            path: '/api/news/archive',
            methods: ['GET'],
            handler: $this->archive->index(...),
        );
    }
}
```

Add this entry inside the array returned by `config/modules.php`.
The default file already imports `ModuleOrigin`.

```php
'app.news' => [
    'class' => \App\Modules\News\NewsModule::class,
    'origin' => ModuleOrigin::Community,
    'enabled' => true,
],
```

```sh
php relay module:list
php relay route:list
php relay diagnostic:run
```

Expect both routes to accept GET and return `[]` until you customize their
controllers. Set `enabled` to `false` and repeat the checks. The module stays
visible as disabled and both routes disappear.

## Handle file collisions

Preview destinations before generating files. A module preview validates
and renders templates without testing write permissions. A controller
preview lists destinations. If a destination exists, inspect it before
choosing another name. An existing controller can prevent creation of the
entire HTTP module, even when the module file is absent.
