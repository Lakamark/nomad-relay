# Security Policy

NomadRelay is an open-source PHP ecosystem under active development.

Security considerations apply to all packages maintained within
this repository, including application infrastructure, development
tools and deployment configurations.

## Supported versions

NomadRelay is currently in the alpha stage of development.

There is no stable release or maintained backport branch yet.

We recommend evaluating pre-release versions in isolated environments
using synthetic data.

Security fixes may require upgrading to a newer pre-release version.

## Reporting a vulnerability

Please report suspected security vulnerabilities privately.

Use **Report a vulnerability** in the repository's Security tab
when private vulnerability reporting is available.

Otherwise, contact a maintainer through a private communication
channel.

If no private contact is available, open an issue titled
**Request a private security contact** containing only a request
for a confidential communication channel.

Do not disclose vulnerability details through public issues,
pull requests, discussions or continuous integration logs.

## Information to include

When reporting a vulnerability privately, include:

- The affected package and version or commit.
- The PHP version and operating system.
- Relevant dependency versions.
- A description of the expected and observed behavior.
- The potential security impact.
- A minimal reproduction using synthetic data.
- Relevant configuration with sensitive information removed.

Never include passwords, access tokens, private keys, production
credentials or personal information.

## Coordinated disclosure

Please coordinate public disclosure with the maintainers.

Allow sufficient time to investigate the report, prepare a fix
and communicate upgrade instructions to affected users.

## Security boundaries

### Modules and extensions

Modules and extensions execute PHP code with the permissions of
the application.

Module isolation and dependency injection do not provide a security
sandbox.

Review third-party code and its dependencies before installation
or activation.

### Application configuration

Applications are responsible for their authentication, authorization,
network exposure and deployment configuration.

Keep credentials and sensitive configuration outside version control.

Use the minimum permissions required by each application and service.

### Development and administration tools

Restrict access to administrative commands and maintenance operations.

Review generated code and configuration before deployment.

Only enable development tools in environments where they are needed.

### Local networks and legacy devices

Local network access does not establish trust.

Applications should enforce appropriate access controls regardless
of network location.

When supporting older devices, consider browser limitations,
operating system support and available security updates.

### Dependencies

Review dependency security advisories regularly.

Run `composer audit` and evaluate available security updates.

Test dependency upgrades before deploying them.

## Scope

This policy covers code and documentation maintained by the
NomadRelay project.

Third-party modules, external services and independently maintained
applications may have their own security policies.

For vulnerabilities affecting third-party dependencies, follow
the relevant upstream security reporting process.
