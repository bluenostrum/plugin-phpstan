# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Releases before 1.31.0 are not recorded here; their tags and commits on GitHub describe them.

## [Unreleased]

## [1.31.2] - 2026-11-02

### Fixed

- `phpstan/phpstan-doctrine` is required at `^2.0.12`: up to 2.0.11 the extension builds its Doctrine EntityManager without PHP's native lazy objects, and PHPStan stops with "Symfony LazyGhost is not available" on every file when the lowest versions are installed.
- `BuiltInSensitiveParametersTest` checks only the extensions the generated map covers, so PECL extensions loaded on the machine (redis, memcached, imap) no longer fail it. `BuiltInSensitiveParameters::coversExtension()` names the php-src extensions the map was built from, and `bin/generate-sensitive-parameters` records them.

## [1.31.1] - 2026-11-02

### Changed

- Xdebug is no longer a dev requirement, so the lock installs without it; the composer scripts switch it on for coverage and mutation testing through `XDEBUG_MODE`.

## [1.31.0] - 2026-11-02

### Added

- `extension.neon` turns on the strictness options level max leaves off: `checkBenevolentUnionTypes`, `checkMissingCallableSignature`, `checkTooWideReturnTypesInProtectedAndPublicMethods`, `checkUninitializedProperties`, `reportAnyTypeWideningInVarTag`, `reportPossiblyNonexistentConstantArrayOffset` and `reportPossiblyNonexistentGeneralArrayOffset`. Code reading an array offset it has not proved to exist, or a property it has not initialised, is now reported in every consumer.

[Unreleased]: https://github.com/bluenostrum/plugin-phpstan/compare/1.31.2...HEAD
[1.31.2]: https://github.com/bluenostrum/plugin-phpstan/compare/1.31.1...1.31.2
[1.31.1]: https://github.com/bluenostrum/plugin-phpstan/compare/1.31.0...1.31.1
[1.31.0]: https://github.com/bluenostrum/plugin-phpstan/compare/1.30.0...1.31.0
