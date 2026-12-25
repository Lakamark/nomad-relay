# NomadRelay Core documentation

> [!WARNING]
> **NomadRelay Core is in alpha.** We do not recommend using it in production.
> Public APIs and configuration may change without backward compatibility.

[Choose an installation method](installation.md), then start with [one HTTP route](../README.md#try-a-route) or
[build a standalone application](getting-started.md) that shares a service
between HTTP and CLI entry points.

The [NomadRelay ecosystem](ecosystem.md) explains what Core provides today
and how Toolkit and the planned Skeleton would fit into a deployment.

## Developer guides

| Question | Guide |
| --- | --- |
| How do I diagnose an unexpected response or command failure? | [Troubleshooting](troubleshooting.md) |
| Which contracts can my application use? | [Public API and extension points](public-api.md) |
| How do I configure PHP-DI or supply my own services? | [Container](architecture/container.md) |
| How do I register, enable and initialize a module? | [Modules](architecture/modules.md) |
| When does the kernel boot? | [Application lifecycle](architecture/application.md) |
| How do I handle a dynamic URL or a 405? | [Routing](architecture/routing.md) |
| How do I run or write a check? | [Application diagnostics](architecture/diagnostics.md) |
| Which registrations conflict, and where did they come from? | [Route diagnostics](architecture/route-diagnostics.md) |
| How do I discover and inject HTTP controllers automatically? | [Controller discovery](architecture/controller-discovery.md) |
| Where do I add PSR-15 middleware or inspect a request ID? | [HTTP](architecture/http.md) |
| How do I list routes or load a command on demand? | [Console](architecture/console.md) |
| How do I create a file without overwriting it? | [Generator](architecture/generator.md) |
| What happens during a daylight saving transition? | [Strict date parsing](architecture/datetime.md) |
| Where should database configuration and migrations live? | [Persistence boundaries](architecture/persistence.md) |

## Maintainers

Use the [architecture map](architecture/README.md) to trace dependencies.
Read [contribution guidelines](../CONTRIBUTING.md) and [testing](testing.md)
before changing behavior. Check the [CI matrix](testing.md#continuous-integration) for platform coverage. The [consumer lab](../scripts/README.md) exercises
a committed Core revision from a separate Composer project.

## Updates and security

Review the [versioning policy](public-api.md#versioning) and
[changelog](../CHANGELOG.md) before upgrading. Follow the
[security policy](../SECURITY.md) to report a suspected vulnerability.
