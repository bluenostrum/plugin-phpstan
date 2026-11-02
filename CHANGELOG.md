# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Releases before 1.31.0 are not recorded here; their tags and commits on GitHub describe them.

## [Unreleased]

## [1.32.0] - 2026-11-02

### Added

- `NoWeakenedConfigurationRule` fails the analysis, with errors that cannot be ignored, when the configuration a consumer runs PHPStan with is weaker than this package's. It compares what PHPStan actually runs, after every include, override and command-line option, with `src/ConfigurationReference.php`, taken from a PHPStan run on `extension.neon` alone:
  - every rule of the reference must run, as many times: a lower level, a strict rule switched off or an extension left out is reported, more rules are fine;
  - every parameter keeps its value or moves to a stricter one, PHPStan's defaults included, except those of the machine, the run or the project; a higher `type_coverage`, level 10 for `max` and options that only add checks pass;
  - the lists that only switch checks off, such as `universalObjectCratesClasses` and the unchecked exceptions, add nothing to the reference's;
  - no `ignoreErrors` entry without a path, with a baseline's `count`, with `reportUnmatched: false`, or covering all of `src/`; `src/` and `tests/` analysed, and `excludePaths` covering neither, however the path or glob is spelled.

  A rule class or parameter the installed PHPStan or extension does not have is skipped, so consumers on a newer or older release are compared on what they have. `AnalysedFileCollector` makes the rule run once per analysis.
- `bin/generate-configuration-reference` regenerates `src/ConfigurationReference.php`, and `composer reference`, now in `check` and `ci`, fails while it is out of date: rerun the generator after changing `extension.neon` or updating PHPStan or an extension.

### Changed

- `nette/neon` is a dev requirement, for the generator and the test that checks the reference against `extension.neon`.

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

[Unreleased]: https://github.com/bluenostrum/plugin-phpstan/compare/1.32.0...HEAD
[1.32.0]: https://github.com/bluenostrum/plugin-phpstan/compare/1.31.2...1.32.0
[1.31.2]: https://github.com/bluenostrum/plugin-phpstan/compare/1.31.1...1.31.2
[1.31.1]: https://github.com/bluenostrum/plugin-phpstan/compare/1.31.0...1.31.1
[1.31.0]: https://github.com/bluenostrum/plugin-phpstan/compare/1.30.0...1.31.0
