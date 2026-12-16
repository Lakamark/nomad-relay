# NomadRelay Core documentation

Start with [one HTTP route](../README.md#try-a-route) or
[build a standalone application](getting-started.md) that shares a service
between HTTP and CLI entry points.

The [NomadRelay ecosystem](ecosystem.md) explains what Core provides today
and how the planned Toolkit and Skeleton would fit into a deployment.

## Developer guides

| Question | Guide |
| --- | --- |
| Which contracts can my application use? | [Public API and extension points](public-api.md) |
| How do I configure PHP-DI or supply my own services? | [Container](architecture/container.md) |
| How do I register, enable and initialize a module? | [Modules](architecture/modules.md) |
| When does the kernel boot? | [Application lifecycle](architecture/application.md) |
| How do I handle a dynamic URL or a 405? | [Routing](architecture/routing.md) |
| Where do I add PSR-15 middleware or inspect a request ID? | [HTTP](architecture/http.md) |
| How do I list routes or load a command on demand? | [Console](architecture/console.md) |
| How do I generate a module in my own namespace? | [Generator](architecture/generator.md) |
| What happens during a daylight saving transition? | [Strict date parsing](architecture/datetime.md) |
| Where should database configuration and migrations live? | [Persistence boundaries](architecture/persistence.md) |

## Maintainers

Use the [architecture map](architecture/README.md) to trace dependencies.
Read [contribution guidelines](../CONTRIBUTING.md) and [testing](testing.md)
before changing behavior. The [consumer lab](../scripts/README.md) exercises
a committed Core revision from a separate Composer project.

## Historical research

[Hydration measurements](experiments/hydration.md) and the
[persistence experiment](experiments/persistence.md) document earlier
investigations. Their packages and test fixtures belong to those experiments.
The guides above describe the current Core.
