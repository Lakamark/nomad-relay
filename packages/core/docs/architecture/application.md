# Assemble and boot an application

`NomadRelay\Application\Application` implements the PSR-15 request handler
contract. Its two entry points are `boot()` and `handle($request)`.
Use `ApplicationFactory` for the standard pipeline.

## Optional application bridge

Applications that use environment configuration, module declarations
and application-specific service definitions can use
`ApplicationBootstrapper` to coordinate runtime construction.

The bootstrapper delegates application assembly to
`ApplicationFactory` and exposes the resulting runtime.

See [Application bridge](application-bridge.md) for configuration,
service registration and shared HTTP and console initialization.

## Default assembly

After loading Composer, create a container and configure the registry before
building the application.

```php
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleRegistry;
use Psr\Http\Message\ServerRequestFactoryInterface;

$container = new ContainerFactory()->create();
$registry = $container->get(ModuleRegistry::class);
$application = $container->get(ApplicationFactory::class)->create($registry);

$request = $container->get(ServerRequestFactoryInterface::class)
    ->createServerRequest('GET', '/');

$response = $application->handle($request);
```

An empty registry with no application routes yields a 404. Add
[modules](modules.md) to the registry, pass [routes](routing.md) through
`applicationRoutes` or supply [middleware definitions](http.md) through
`middlewares`.

## Share the application router

When a tool needs the router, replace the factory call above with this one.

```php
$runtime = $container->get(ApplicationFactory::class)->createRuntime($registry);
$application = $runtime->application;
$router = $runtime->router;
```

Both factory methods accept the same arguments and leave the kernel unbooted.
Each call builds a new pipeline. Keep the returned runtime to inspect the
router used by that pipeline. See [Application diagnostics](diagnostics.md).

## Bring an existing PSR-11 container

If the host already supplies `$container`, construct the factory directly.
The container must resolve enabled module classes. The HTTP factories can
come from one object implementing all four required interfaces.

```php
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Modules\ModuleRegistry;
use Nyholm\Psr7\Factory\Psr17Factory;

$http = new Psr17Factory();
$factory = new ApplicationFactory(
    moduleLoaderFactory: new ModuleLoaderFactory($container),
    responseFactory: $http,
    streamFactory: $http,
    uploadedFileFactory: $http,
    serverRequestFactory: $http,
);

$application = $factory->create(new ModuleRegistry());
```

Pass a PSR-3 logger as the optional `logger` argument to capture unexpected
failures. The default is a null logger.

## Lifecycle and failure boundaries

| Stage | What happens | Where a failure appears |
| --- | --- | --- |
| Assembly | Validate middleware, resolve modules, build the kernel, router and pipeline | Exceptions reach the caller of `create()` |
| Explicit boot | `$application->boot()` invokes the kernel | Exceptions reach the caller of `boot()` |
| First request | Boot middleware initializes a pending kernel before community middleware | The standard HTTP error boundary handles boot failures |
| Later requests | A booted kernel skips automatic boot | Request handlers and middleware run again |

Assembly shares the resolved modules between the kernel and router. It
does not call `load()`. Explicit boot is optional. The standard middleware
checks the boot state before calling the kernel.

```mermaid
stateDiagram-v2
    [*] --> Pending
    Pending --> Booting: boot()
    Booting --> Booted: all modules loaded
    Booting --> Failed: module load failed
```

A second explicit boot after success throws `KernelAlreadyBootedException`.
Re-entry while booting throws `KernelBootInProgressException`. A failed
module raises `ModuleLoadException` with the original cause as its previous
exception. Later boot attempts raise `KernelBootFailedException`. Fix the
cause and assemble a fresh application. Earlier module side effects can
remain after a failure.

When assembling `Application` manually, the supplied handler determines
request behavior. Automatic boot and HTTP exception conversion depend on
the middleware the host installs.

[Container](container.md) · [HTTP pipeline](http.md) · [Architecture map](README.md)
