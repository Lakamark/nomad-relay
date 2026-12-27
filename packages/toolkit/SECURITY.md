# Security policy

NomadRelay Toolkit is in alpha. Report issues against the latest alpha or
the current main branch. There is no maintained backport branch.

## Report a vulnerability privately

Use [GitHub private vulnerability reporting](https://github.com/Lakamark/nomad-relay-toolkit/security/advisories/new).
If the form is unavailable, contact a maintainer privately or open an issue
titled **Request a private security contact** without technical details.

Include the Toolkit and Core versions, PHP version, operating system,
a minimal reproduction using synthetic data, and the expected and actual
behavior. Explain which files or application data could be affected.

Keep exploit details out of public issues, pull requests and CI logs.
Remove credentials, personal data and private paths from shared examples.

## Using Toolkit

Run generators in a trusted project with limited filesystem permissions.
Preview changes with `--dry-run` and review generated files before committing.
Diagnostics execute application code. Only load trusted diagnostics and
review their output before sharing it.
