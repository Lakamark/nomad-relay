# Persistence integration experiment

Archived experiment · [lab/persistence-poc](https://github.com/Lakamark/nomad-relay-core/tree/44cb22ffad2b84a7419025665e2f83a003bf7d74)

## Question

Can an application use Doctrine DBAL and module-specific migrations with
the existing module loader and HTTP pipeline without changing Core
production classes?

## What the experiment exercised

- A PHP-DI container supplied a DBAL connection to a repository and
  injected that repository into an HTTP module.
- Resolving the module left connection opening deferred. HTTP requests
  exercised reads and writes against SQLite.
- A file-backed database preserved data across independent connections.
  The test applied migrations to the connection used by the writer.
- A sample application configured migration paths for two modules.
  Database tests requested migrations explicitly.
- A separate application served a status route without a database binding.

The experiment exercised MySQL configuration without connecting to a live
MySQL server. It provides no evidence for MySQL schema portability,
transaction behavior or production performance.

## Decision

The existing injection and module contracts supported these scenarios.
Database configuration, repositories and migration execution remain
[application responsibilities](../architecture/persistence.md). The archived
test utilities and example module layout have no compatibility guarantee.

[Hydration measurements](hydration.md) · [Documentation index](../README.md)
