# Application-owned persistence

A dashboard that displays the current time can run with no database.
A dashboard that saves preferences can use the same module registry,
container and HTTP pipeline. The difference lives in the application
services that the module receives.

## Decide where each responsibility belongs

| Decision | Owner |
| --- | --- |
| Resolve enabled module classes through PSR-11 | Core |
| Choose a database driver and install packages | Application |
| Read credentials and configure connections | Application bootstrap |
| Define queries, row mapping and domain validation | Application or feature module |
| Discover migrations, select modules and schedule upgrades | Application deployment process |
| Define transactions and consistency requirements | Service coordinating the operation |

## Add storage to a feature

1. Define the operation the feature needs, such as loading the preferences
   for one dashboard. Keep storage-specific details in the service that
   performs it.
2. Install the chosen client in the consuming project. Register its
   configuration and service bindings in the [container](container.md).
3. Inject the service into the module. Keep credentials out of route
   definitions and avoid database work in constructors when you need
   deferred connections.
4. Test the feature with the driver you intend to deploy. If data must
   survive reconnection, close the writer and verify the result through
   an independent reader.

Core provides no shared repository superclass, ORM, migration runner or
hydration interface. A module may ship migration files. The host selects
their locations and decides when to run them. Registering a module does
not make Core execute migrations.

For simple rows, explicit construction keeps conversions visible. When
mapping dates, choose the representation and timezone at the application
boundary. [StrictDateTimeParser](datetime.md) can reject invalid input
independently of the storage library.

## Dependency changes

Applications that used Doctrine DBAL, Doctrine Migrations, Symfony Clock,
Symfony Dotenv or Symfony Validator through earlier Core revisions should
declare the packages they use directly. Review the application's Composer
manifest before upgrading.

[Architecture map](README.md) · [Module lifecycle](modules.md)
