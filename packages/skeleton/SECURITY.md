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
- Keep environment files and credentials outside version control.
- Disable debugging in production.
- Install only trusted modules and dependencies.
- Restrict filesystem permissions.
- Review generated code before deployment.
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
