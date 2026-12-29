# Security Policy

NomadRelay Skeleton is a starter application for building modular PHP
applications using NomadRelay Core and Toolkit.

The project is currently in alpha development.

## Supported versions

Security fixes are intended for the latest development version and
the latest available alpha release.

No long-term support or maintained backport branches are currently
provided.

## Reporting a vulnerability

Please report suspected vulnerabilities privately to a project
maintainer.

Use GitHub private vulnerability reporting when available.

If no private reporting channel is available, open an issue titled
**Request a private security contact** without including technical
details.

Do not disclose vulnerabilities through public issues, pull requests
or CI logs before coordinated disclosure.

When reporting a vulnerability, include:

- Affected application and dependency versions.
- PHP version and operating system.
- Minimal reproduction steps using synthetic data.
- Expected and actual behavior.
- Potential security impact.

Never include credentials, private keys, personal information or
production data.

## Application security

Developers deploying applications based on this Skeleton should:

- Expose only the `public/` directory through the web server.
- Keep `.env`, `.env.local` and credentials outside version control.
  Use placeholders for sensitive values in `.env.example`.
- Review the system environment of both the web server and CLI. Each
  process can override values from the application's environment files.
- Keep `#[SensitiveParameter]` on the provider's environment argument.
  It protects that argument in exception traces. Avoid logging the
  environment array or including credentials in exception messages.
- Treat `config/modules.php`, `config/environment.php` and `config/console.php`
  as executable PHP. Restrict write access to trusted maintainers and deployment tools.
- Disable application debugging and PHP error display in production.
  Keep PHP logs outside the document root and restrict access. The HTTP
  entry point logs the exception class for handled environment failures.
  CLI diagnostics may include configuration key names and file names.
- Toolkit generators remain available with `--no-dev`. Restrict write
  access to source files and review changes before deployment.
- Install only trusted modules and dependencies.
- Restrict filesystem permissions.
- Regularly run `composer audit`.
- Keep PHP and application dependencies updated.

## Dependencies

Security vulnerabilities affecting upstream dependencies should also
be reported through their respective security channels.

- [NomadRelay Core](https://github.com/Lakamark/nomad-relay-core/security/policy)
- [NomadRelay Toolkit](https://github.com/Lakamark/nomad-relay-toolkit/security/policy)

## Derived applications

Applications created from this Skeleton are independently maintained.

Application maintainers should replace this policy with their own
security reporting procedures and supported version policy.
