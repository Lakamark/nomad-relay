# Security policy

NomadRelay Core is in alpha. We recommend evaluating it in an isolated
environment with test data. There is no stable release or maintained
backport branch yet.

## Report a suspected vulnerability

Use **Report a vulnerability** in the repository's Security tab if that
option is available. Otherwise, contact a maintainer directly. If you have
no private contact, open an issue titled **Request a private security
contact** with only a request for a confidential channel.

Keep reproduction steps, affected endpoints and exploit details out of
issues, pull requests and CI logs. Once a private channel is available,
include the following information.

- The affected Core commit or version, PHP version and operating system.
- The expected behavior, observed behavior and potential impact.
- A minimal reproduction using synthetic data and redacted configuration.

Never send passwords, tokens, private keys or production data. Coordinate
disclosure with the maintainer so users have time to apply a fix.

## Running applications

A module runs PHP code with the application's permissions. Review modules
before enabling them. Keep secrets outside the repository, restrict access
to administration commands and review dependency advisories with
`composer audit`. Test dependency upgrades before deploying them.
