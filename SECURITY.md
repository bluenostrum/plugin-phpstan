# Security policy

## Supported versions

Fixes land in the latest release of the newest major version only.

## Reporting a vulnerability

Report it privately through GitHub: open the repository's **Security** tab and choose
**Report a vulnerability**. Please do not open a public issue, pull request or discussion for it.

Describe what is affected, the versions you checked and how to reproduce it. You will get an
answer once the report has been looked at, and the fix is released with an advisory crediting you,
unless you ask not to be named.

## Scope

The package runs inside a project's development tooling, so the reports that matter most are:

- `composer phpstan` running something other than PHPStan, or writing outside the project's `var/`;
- a setting under `extra.bluenostrum.phpstan` that lets a dependency's code run at analysis time
  beyond what PHPStan itself loads;
- a security rule (TLS verification, file permissions, weak hashes, sensitive parameters) that
  misses the pattern it documents, so code it claims to catch passes.

A rule that is stricter than you would like, or a pattern a rule does not claim to cover, is not a
vulnerability: open an ordinary issue for it.
