# Configure the application

Both entry points load [bootstrap/app.php](../bootstrap/app.php).
Keep [config/environment.php](../config/environment.php) in place even if
you have no custom keys. The default declaration uses two empty arrays.

## Built-in settings

| Built-in key | Default | Accepted values or example |
| --- | --- | --- |
| `APP_NAME` | `NomadRelay` | A non-empty name such as `NomadeHome` |
| `APP_ENV` | `production` | `local`, `development`, `testing`, `staging`, `production` |
| `APP_DEBUG` | `false` | Use `true` or `false`. Production requires `false`. |
| `APP_TIMEZONE` | `America/Toronto` | A supported timezone such as `UTC` |
| `APP_LOCALE` | `en` | Core normalizes `fr-CA` to `fr_CA` |


Do not redeclare these keys in the application. To change a default, set
the key in the process environment or in a local file.

## Environment


To override defaults, create `.env.local` beside `composer.json`. Both
`.env` and `.env.local` are optional. See [.env.example](../.env.example)
for the built-in settings.

```dotenv
APP_ENV=local
APP_LOCALE=fr-CA
```

For each key, the first available source wins.

1. System environment of the PHP process
2. `.env.local`
3. `.env`
4. Core defaults for built-in settings

If HTTP and CLI behavior differs, compare the environment of the web server
with that of your shell. Keep local configuration and credentials out of Git.

## Inject settings into a service

Declare custom keys in [config/environment.php](../config/environment.php).
Keep the existing import and replace the return statement.

```php
return new EnvironmentKeys(
    required: [],
    optional: ['DASHBOARD_LOCATION', 'DASHBOARD_TITLE'],
);
```

In `.env.local`, declare a key before referencing it in the same file.

```dotenv
DASHBOARD_LOCATION=Quebec
DASHBOARD_TITLE=Weather_${DASHBOARD_LOCATION:-Canada}
```

This produces `Weather_Quebec`. An empty location selects the fallback
`Canada`. Move a key to `required` if the application cannot start without
it. A missing or blank required value stops initialization even when the
module that uses it is disabled.

Create `src/DashboardSettings.php`.

```php
<?php

declare(strict_types=1);

namespace App;

/** Supplies the title displayed on the dashboard. */
final readonly class DashboardSettings
{
    public function __construct(public string $title)
    {
    }
}
```

In [ApplicationServiceProvider](../src/Providers/ApplicationServiceProvider.php),
keep the signature and `#[SensitiveParameter]` attribute. Replace the body of
`register()` with the following code.

```php
$title = trim($environment['DASHBOARD_TITLE'] ?? '');

return [
    \App\DashboardSettings::class => new \App\DashboardSettings(
        $title === '' ? 'Dashboard' : $title,
    ),
];
```

A module can now request `\App\DashboardSettings` in its constructor.
For services specific to an enabled module, check
`$modules->isEnabled('app.weather')` using your module's identifier.


## Diagnose configuration errors

- Declare custom keys before adding them to an environment file. An
  undeclared key in that file can prevent startup.
- A blank required value in `.env.local` overrides a usable value in `.env`.
  Remove the override or provide a nonblank value. Whitespace alone fails
  required-value validation.
- A required value containing an unresolved reference such as
  `Weather_${MISSING_KEY}` fails validation. Use a fallback when appropriate.
- File order matters. In the example above, moving the title above the
  location causes an invalid reference order for a direct reference
  without a fallback.

After a change, run `php relay module:list` and request the status endpoint
using the web server's environment. Never print the full environment when
investigating a failure. See [startup failures](deployment.md#startup-failures).
