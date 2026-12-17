# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Releases before 1.31.0 are not recorded here; their tags and commits on GitHub describe them.

## [Unreleased]

### Changed

- Requires `bluenostrum/plugin-composer` `^2.0.0`, and the repository develops against the other bluenostrum plugins' public releases.

## [3.0.0] - 2026-12-17

### Added

- Rule sets: each group of rules is a NEON file under `resources/rules/` (`construct`, `reference`, `cast`, `type`, `naming`, `clock`, `security`, `deprecated`, `suppression`, `doctrine`, `test`, `function`) holding its rules and nothing else, so a project can include the ones it wants from its own `phpstan.neon`, at its own level and paths, without `composer phpstan`. The shared `extension.neon` includes all of them.
- The package metadata names its homepage, issue tracker, source and security policy, and keywords for Packagist search.

### Changed

- Released publicly on Packagist under the MIT licence; it was proprietary.
- Every dependency installs from Packagist: the bluenostrum.com Composer repository is gone, and CI needs no private access token.
- Requires `bluenostrum/plugin-composer` `^1.2.1 || ^2.0`: 2.0.0 is the same code as 1.2.1, released under the MIT licence.
- `composer phpstan` analyses `src/` and `tests/` only where the project has them, so a project without tests runs it; before, PHPStan stopped on the missing path. The shared `extension.neon` no longer sets `paths`, so a project including it from its own `phpstan.neon` names the paths it analyses there.
- `NoImplicitNowRule` also reports a constant string without a year, which PHP completes from the system clock: `'today'`, `'tomorrow'`, `'+1 day'`, `'12:00'`, `'next monday'`, `'1 January'`. A string with a year passes, relative parts included (`'2026-01-01 +1 day'`), as does one PHP rejects. Code building such dates meets new errors: inject a PSR-20 clock and derive the date from its `now()`.
- The rules move from `Bluenostrum\PhpStan\Rule` into sub-namespaces naming what they govern: `Construct`, `Reference`, `Cast`, `Type`, `Naming`, `Clock`, `Security`, `Deprecated`, `Suppression`, `Doctrine`, `Test`, `Architecture` and `BuildingBlock`, the README sections following them. Their class names stay; a project naming a rule class (under `extra.bluenostrum.phpstan.services` or `rules`, in its own `extension.neon` or in code composing a building block) names it in its new namespace, e.g. `Bluenostrum\PhpStan\Rule\BuildingBlock\FinalClassRule`.
- `extra.bluenostrum.phpstan.includes` takes any `.neon` file inside the project, a package's under `vendor/` such as Larastan's or the project's own, not only those under `vendor/bluenostrum/` and the root `extension.neon`. An include, and every file it includes in turn, may not set a parameter the shared configuration owns: those the shared `extension.neon` sets (`level`, `tmpDir`, the strictness options, `ignoreErrors`, `type_coverage`), `paths`, `excludePaths` and `strictRules`. An include doing so, naming a missing file or one whose path holds a parameter other than `%currentWorkingDirectory%` and `%rootDir%`, or holding no valid NEON, is refused with the file and the parameter. An include reaching the shared `extension.neon` or one of its rule sets is refused too: `composer phpstan` includes them already.
- The error identifiers follow the namespaces, as `bluenostrum.<namespace>.<what>`; the forbidden functions are `bluenostrum.function.<name>`. The `doctrine`, `test`, `clock.implicitNow` and `security.sensitiveParameter*` identifiers keep their names; the others are renamed as below. An `ignoreErrors` entry naming an old identifier matches nothing and is reported as unmatched.

| Before | Now |
|---|---|
| `bluenostrum.abstractPrefix.forbidden` | `bluenostrum.naming.abstractPrefix` |
| `bluenostrum.anonymousClass.forbidden` | `bluenostrum.construct.anonymousClass` |
| `bluenostrum.arrayItemByReference.forbidden` | `bluenostrum.reference.arrayItem` |
| `bluenostrum.arrayPush.forbidden` | `bluenostrum.function.arrayPush` |
| `bluenostrum.assert.instanceofNarrowing` | `bluenostrum.type.assertInstanceof` |
| `bluenostrum.assert.isTypeOnMixed` | `bluenostrum.buildingBlock.assertIsType` |
| `bluenostrum.assignByReference.forbidden` | `bluenostrum.reference.assign` |
| `bluenostrum.attribute.target` | `bluenostrum.buildingBlock.attributeTarget` |
| `bluenostrum.callUserFunc.forbidden` | `bluenostrum.function.callUserFunc` |
| `bluenostrum.castFunction.forbidden` | `bluenostrum.function.castFunction` |
| `bluenostrum.castToArray.forbidden` | `bluenostrum.cast.toArray` |
| `bluenostrum.castToObject.forbidden` | `bluenostrum.cast.toObject` |
| `bluenostrum.clock.forbidden` | `bluenostrum.function.clock` |
| `bluenostrum.closureUseByReference.forbidden` | `bluenostrum.reference.closureUse` |
| `bluenostrum.compact.forbidden` | `bluenostrum.function.compact` |
| `bluenostrum.datetime.immutable` | `bluenostrum.type.dateTimeImmutable` |
| `bluenostrum.debug.forbidden` | `bluenostrum.function.debug` |
| `bluenostrum.die.forbidden` | `bluenostrum.construct.die` |
| `bluenostrum.echo.forbidden` | `bluenostrum.construct.echo` |
| `bluenostrum.else.forbidden` | `bluenostrum.construct.else` |
| `bluenostrum.elseif.forbidden` | `bluenostrum.construct.elseIf` |
| `bluenostrum.empty.forbidden` | `bluenostrum.construct.empty` |
| `bluenostrum.emptyCatch.forbidden` | `bluenostrum.construct.emptyCatch` |
| `bluenostrum.enum.mustBeBacked` | `bluenostrum.type.backedEnum` |
| `bluenostrum.environment.forbidden` | `bluenostrum.function.environment` |
| `bluenostrum.errorSuppression.forbidden` | `bluenostrum.construct.errorSuppression` |
| `bluenostrum.eval.forbidden` | `bluenostrum.construct.eval` |
| `bluenostrum.exception.unchainedCause` | `bluenostrum.construct.unchainedCause` |
| `bluenostrum.extract.forbidden` | `bluenostrum.function.extract` |
| `bluenostrum.foreachByReference.forbidden` | `bluenostrum.reference.foreach` |
| `bluenostrum.funcGetArgs.forbidden` | `bluenostrum.function.funcGetArgs` |
| `bluenostrum.getDefinedVars.forbidden` | `bluenostrum.function.getDefinedVars` |
| `bluenostrum.gettype.forbidden` | `bluenostrum.function.gettype` |
| `bluenostrum.globalKeyword.forbidden` | `bluenostrum.construct.globalKeyword` |
| `bluenostrum.goto.forbidden` | `bluenostrum.construct.goto` |
| `bluenostrum.httpResponseHeader.forbidden` | `bluenostrum.deprecated.httpResponseHeader` |
| `bluenostrum.infectionSuppression.forbidden` | `bluenostrum.suppression.infection` |
| `bluenostrum.infoDisclosure.forbidden` | `bluenostrum.function.infoDisclosure` |
| `bluenostrum.interfaceSuffix.forbidden` | `bluenostrum.naming.interfaceSuffix` |
| `bluenostrum.isNull.forbidden` | `bluenostrum.function.isNull` |
| `bluenostrum.isset.forbidden` | `bluenostrum.construct.isset` |
| `bluenostrum.legacyAlias.forbidden` | `bluenostrum.function.legacyAlias` |
| `bluenostrum.legacyRand.forbidden` | `bluenostrum.function.legacyRand` |
| `bluenostrum.libxmlDisableEntityLoader.forbidden` | `bluenostrum.function.libxmlDisableEntityLoader` |
| `bluenostrum.magicMethod.forbidden` | `bluenostrum.construct.magicMethod` |
| `bluenostrum.mail.forbidden` | `bluenostrum.function.mail` |
| `bluenostrum.module.forbiddenDependency` | `bluenostrum.architecture.moduleDependency` |
| `bluenostrum.module.forbiddenVendor` | `bluenostrum.architecture.vendor` |
| `bluenostrum.mysqliExecute.forbidden` | `bluenostrum.function.mysqliExecute` |
| `bluenostrum.nonCanonicalCast.forbidden` | `bluenostrum.cast.nonCanonical` |
| `bluenostrum.noopResourceClose.forbidden` | `bluenostrum.function.noopResourceClose` |
| `bluenostrum.output.forbidden` | `bluenostrum.function.output` |
| `bluenostrum.parameterByReference.forbidden` | `bluenostrum.reference.parameter` |
| `bluenostrum.parseUrl.forbidden` | `bluenostrum.function.parseUrl` |
| `bluenostrum.permissions.worldWritable` | `bluenostrum.security.worldWritable` |
| `bluenostrum.phpcsSuppression.forbidden` | `bluenostrum.suppression.phpcs` |
| `bluenostrum.phpstanSuppression.forbidden` | `bluenostrum.suppression.phpstan` |
| `bluenostrum.print.forbidden` | `bluenostrum.construct.print` |
| `bluenostrum.psalmSuppression.forbidden` | `bluenostrum.suppression.psalm` |
| `bluenostrum.randomizer.forbidden` | `bluenostrum.function.randomizer` |
| `bluenostrum.regex.dollarEndOnly` | `bluenostrum.type.dollarEndOnly` |
| `bluenostrum.returnByReference.forbidden` | `bluenostrum.reference.return` |
| `bluenostrum.setAccessible.forbidden` | `bluenostrum.deprecated.setAccessible` |
| `bluenostrum.shellExecution.forbidden` | `bluenostrum.construct.shellExecution` |
| `bluenostrum.sleep.forbidden` | `bluenostrum.function.sleep` |
| `bluenostrum.staticProperty.forbidden` | `bluenostrum.construct.staticProperty` |
| `bluenostrum.strictTypes.missing` | `bluenostrum.type.strictTypes` |
| `bluenostrum.stringInterpolation.forbidden` | `bluenostrum.construct.stringInterpolation` |
| `bluenostrum.superglobal.forbidden` | `bluenostrum.construct.superglobal` |
| `bluenostrum.switch.forbidden` | `bluenostrum.construct.switch` |
| `bluenostrum.tls.verificationDisabled` | `bluenostrum.security.tlsVerification` |
| `bluenostrum.triggerError.forbidden` | `bluenostrum.function.triggerError` |
| `bluenostrum.uniqid.forbidden` | `bluenostrum.function.uniqid` |
| `bluenostrum.unserialize.forbidden` | `bluenostrum.function.unserialize` |
| `bluenostrum.utf8EncodeDecode.forbidden` | `bluenostrum.function.utf8EncodeDecode` |
| `bluenostrum.weakHash.forbidden` | `bluenostrum.function.weakHash` |
| `bluenostrum.weakHashAlgorithm.forbidden` | `bluenostrum.security.weakHashAlgorithm` |

### Removed

- The extensions installed `bluenostrum/*` packages declare under `extra.phpstan.includes` are no longer included on their own. A project requiring `bluenostrum/framework` lists `vendor/bluenostrum/framework/extension.neon` under `extra.bluenostrum.phpstan.includes`.

## [2.8.0] - 2026-12-15

### Fixed

- `ModuleBoundaryRule` and `VendorBoundaryRule` check a file declared directly in a module's namespace (`App\Billing`, not only `App\Billing\Service`), whose imports bypassed the declared dependencies and vendors. A consumer with such a file may meet new errors and need to list the dependency or vendor it imports. A file in the root namespace itself still belongs to no module.

## [2.7.0] - 2026-12-11

### Removed

- The `ForbiddenAttributeRule` registration banning `#[DoesNotPerformAssertions]` (`bluenostrum.test.doesNotPerformAssertions`). PHPUnit 13.5 deprecates `expectNotToPerformAssertions()` in favour of the attribute, so a test that only proves code runs without throwing carries the attribute instead.

## [2.6.1] - 2026-12-11

### Changed

- Requires `bluenostrum/plugin-composer` `^1.2.0`, its PHP 8.6 release, up from `^1.1.0`. The development requirements are raised to the installed versions: the bluenostrum tool plugins' PHP 8.6 releases (`plugin-captainhook` `^2.4.0`, `plugin-dependency-analyser` `^2.3.0`, `plugin-infection` `^2.1.0`, `plugin-phpcs` `^2.2.0`, `plugin-phpunit` `^1.3.0`, `plugin-rector` `^2.3.1`), `doctrine/orm` `^3.8.0`, `nikic/php-parser` `^5.10`, `phpunit/phpunit` `^13.5.2`, `symfony/console` `^8.2.1` and `webmozart/assert` `^2.6`.
- The lock moves to PHPStan 2.4.0 and the latest releases of the bundled extensions (deprecation rules 2.0.7, doctrine 2.1.9, phpunit 2.1.11, strict rules 2.1.3, symfony 2.1.3, webmozart-assert 2.0.1); the `phpstan/phpstan` constraint stays `^2.3.7`. No rule, message or setting changes.
- CI runs on `actions/checkout` v7 and `actions/cache` v6.

### Security

- The development requirement on `composer/composer` is raised to `^2.11.4`, which fixes GHSA-9hpw-685q-356f and GHSA-374h-4mh9-7rpm.

## [2.6.0] - 2026-11-20

### Changed

- Requires PHP 8.6 (`^8.6`), up from 8.5.12; CI runs on 8.6.
- Requires PHPStan 2.3.7 (`phpstan/phpstan` `^2.3.7`), the first release whose bundled native extension loads on PHP 8.6.
- `SensitiveParameterForwardingRule` knows the parameters PHP 8.6 marks `#[\SensitiveParameter]`, its map regenerated from the php-src `php-8.6.0` stubs: the snmp functions and `SNMP` methods, `mhash()` and `mhash_keygen_s2k()`, the sodium ipcrypt, ML-KEM and scalar multiplication functions, `SQLite3::__construct()` and `open()`, `Phar::setSignatureAlgorithm()` and the URI builders.

## [2.5.1] - 2026-11-12

### Changed

- `PhpstanCommand` takes an optional `ProcessExecutor`, so a test runs `composer phpstan` in process and reads PHPStan's output; Composer's own runs PHPStan otherwise. The command tests run in process, since coverage follows no child process; `tests/Composer/run.php` stays for the repository's own `phpstan` script.
- The development requirement on `bluenostrum/plugin-phpunit` is raised to `^1.2.0`, whose `composer coverage` fails below 100% line coverage and runs in `composer ci`; the package is covered to the line. `symfony/console` replaces `symfony/process` among the development requirements.
- Branches no input reaches are restructured away, with no change to what any rule reports: `SensitiveParameterForwardingRule` visits every node and dispatches on the call kinds, `RequirePreviousExceptionPassRule` narrows the thrown calls to the call kinds, `SensitiveParameterMarker` takes PHPStan's `ExtendedParameterReflection`, the class-level rules take the class reflection from `InClassNode`, and `NoOwningOneToOneRule` and `RequiredForeignKeyIndexRule` read attributes from enum reflections as from class ones.
- `Configuration` takes the path of `extension.neon` from `__DIR__`, which PHP keeps free of symbolic links, in place of `realpath()`; the error for a missing shared `extension.neon`, which ships with the package, is gone. The written file does not change.

### Fixed

- `SensitiveParameterForwardingRule` reports a parameter forwarded through a nullsafe call (`$vault?->store($password)`) once, not a second time on the method call PHPStan derives from it.

## [2.5.0] - 2026-11-06

### Added

- Six auto-registered rules forbid every way of creating a PHP reference, since a reference outlives the statement that creates it: `NoAssignByReferenceRule` (`$a = &$b`, `bluenostrum.assignByReference.forbidden`), `NoParameterPassedByReferenceRule` (`&$x` parameters, closures included, `bluenostrum.parameterByReference.forbidden`), `NoReturnByReferenceRule` (`function &name()`, `bluenostrum.returnByReference.forbidden`), `NoForeachByReferenceRule` (`foreach ($a as &$v)`, `bluenostrum.foreachByReference.forbidden`), `NoClosureUseByReferenceRule` (`use (&$x)`, `bluenostrum.closureUseByReference.forbidden`) and `NoArrayItemByReferenceRule` (`[&$a]`, `['k' => &$a]`, `[&$a] = $b`, `bluenostrum.arrayItemByReference.forbidden`). Return the value, or pass a holder object, instead.
- `NoDisabledTlsVerificationRule` and `NoDisabledCurlTlsVerificationRule`, auto-registered: switching TLS certificate verification off is reported (`bluenostrum.tls.verificationDisabled`) — `verify_peer`, `verify_peer_name`, `verify_host` or `verify` set to `false` in an options array (stream contexts, Symfony HttpClient, Guzzle), and `CURLOPT_SSL_VERIFYPEER` or `CURLOPT_SSL_VERIFYHOST` (and their `CURLOPT_PROXY_` forms) set to `false` or `0` in an array or through `curl_setopt()`.
- `NoPermissiveFilePermissionsRule`, auto-registered: `chmod()` or `mkdir()` with a constant mode carrying the world-write bit, and `umask()` with a mask that does not clear it, are reported (`bluenostrum.permissions.worldWritable`).
- `RequiredTableNameRule`, auto-registered: an `#[Entity]` without a `#[Table]` carrying a non-empty `name` is reported (`bluenostrum.doctrine.tableName`), since Doctrine derives the table from the class name, which a rename or a move changes silently. An entity extending another `#[Entity]` is skipped (single-table inheritance).
- `RequiredJoinTableNameRule`, auto-registered: an owning `#[ManyToMany]` without a `#[JoinTable]` that names its table, or a `#[JoinTable]` with a blank name, is reported (`bluenostrum.doctrine.joinTableName`), since Doctrine derives the name from the two table names.
- `RequiredSequenceNameRule`, auto-registered: `#[GeneratedValue]` with the `SEQUENCE` strategy without a `#[SequenceGenerator]` carrying a non-empty `sequenceName`, or a `#[SequenceGenerator]` with a blank one, is reported (`bluenostrum.doctrine.sequenceName`), since Doctrine derives the name from the table and the column.
- `NoEagerFetchRule`, auto-registered: `fetch: 'EAGER'` on `#[ManyToOne]`, `#[OneToOne]`, `#[OneToMany]` and `#[ManyToMany]` is reported (`bluenostrum.doctrine.eagerFetch`); leave the association lazy and fetch-join it in the query that needs it.
- `bluenostrum.clock.forbidden` reports `time()`, `microtime()` and the `date()` family (`date`, `gmdate`, `idate`, `mktime`, `gmmktime`, `strtotime`, `date_create`, `date_create_immutable`, `getdate`, `localtime`, `gettimeofday`, `strftime`, `gmstrftime`), which read the system clock or the default timezone; inject a PSR-20 `ClockInterface`. A class implementing `Psr\Clock\ClockInterface`, directly or through a parent, is exempt, as it is from `NoImplicitNowRule`: a clock has to read the system clock somewhere, and no ignore entry is needed.
- New `ForbiddenFunctionRule` entries: `bluenostrum.getDefinedVars.forbidden` (`get_defined_vars()`), `bluenostrum.gettype.forbidden` (`gettype()`; use `get_debug_type()`), `bluenostrum.infoDisclosure.forbidden` (`phpinfo()`, `highlight_file()`, `show_source()`, `php_uname()`), `bluenostrum.legacyAlias.forbidden` (`join`, `chop`, `sizeof`, `pos`, `key_exists`, `strchr`, `doubleval`, `is_integer`, `is_long`, `is_double`, `is_writeable`, `fputs`, `diskfreespace`, `socket_set_timeout`; use the canonical name), `bluenostrum.libxmlDisableEntityLoader.forbidden` (`libxml_disable_entity_loader()`, a no-op since PHP 8.0), `bluenostrum.mail.forbidden` (`mail()`; use the Symfony Mailer) and `bluenostrum.output.forbidden` (`printf()`, `vprintf()`; `fprintf()` stays allowed, as it writes to any stream).
- Existing entries gain functions: `forward_static_call()` and `forward_static_call_array()` join `callUserFunc`, `openssl_random_pseudo_bytes()` joins `legacyRand`, `crypt()` joins `weakHash`, and `openssl_free_key()`, `openssl_pkey_free()` and `openssl_x509_free()` join `noopResourceClose`.
- `ForbiddenFunctionRule` takes an optional fourth argument, `exemptInterfaces`: code in a class implementing one of them is not checked.
- `NoImplicitNowRule`, auto-registered: `new DateTimeImmutable()` or `new DateTime()` with no argument, `null`, or a constant `'now'` or empty string is reported (`bluenostrum.clock.implicitNow`), since it reads the system clock.
- `bluenostrum.environment.forbidden` reports `setlocale()` and `error_log()`, which change process-wide state. `getenv()`, `putenv()`, `ini_set()`, `set_error_handler()`, `set_exception_handler()`, `error_reporting()` and `date_default_timezone_set()` are not registered for now: they fire widely in test code and entry points.
- `bluenostrum.randomizer.forbidden` reports `shuffle()`, `array_rand()` and `str_shuffle()`; use `Random\Randomizer`.
- `bluenostrum.legacyRand.forbidden` also reports `lcg_value()`, `getrandmax()` and `mt_getrandmax()`.
- `bluenostrum.weakHash.forbidden` also reports `md5_file()`, `sha1_file()` and `crc32()`.
- `NoWeakHashAlgorithmRule`, auto-registered: a constant `md2`, `md4`, `md5`, `sha1`, `crc32`, `crc32b`, `crc32c` or `adler32` algorithm given to `hash()`, `hash_file()`, `hash_hmac()`, `hash_hmac_file()`, `hash_init()` or `hash_pbkdf2()` is reported (`bluenostrum.weakHashAlgorithm.forbidden`), as `hash('md5', $data)` slipped past the `md5()` ban.
- `bluenostrum.weakHash.forbidden` reports calls to `md5()` and `sha1()`; use `hash()` with a stronger algorithm, or `password_hash()` for passwords.
- `bluenostrum.uniqid.forbidden` reports calls to `uniqid()`, which is predictable; use `random_bytes()` or a UUID.

## [2.4.1] - 2026-11-05

### Changed

- The development requirements on the bluenostrum tool plugins are raised to the installed versions, and the settings object is read through a typed helper that the stricter Psalm of `bluenostrum/plugin-psalm` 1.1.2 accepts. No rule, message or setting changes.

## [2.4.0] - 2026-11-05

### Added

- `NoPhpstanSuppressionRule`, auto-registered: a comment holding `@phpstan-ignore`, `@phpstan-ignore-line` or `@phpstan-ignore-next-line` is reported (`bluenostrum.phpstanSuppression.forbidden`), as `@psalm-suppress` and the phpcs suppressions already are. The error is non-ignorable, since it lands on the comment's own line, which an `@phpstan-ignore-line` or a trailing `@phpstan-ignore` would otherwise silence; no `ignoreErrors` entry lifts it either.

### Changed

- The package requires `bluenostrum/plugin-composer` and reads the project through it: `composer.json`, the installed packages, the settings problems and `extra.bluenostrum.exclude` come from the one copy every tool plugin shares, in place of this package's own `Project`, `Problems`, `InvalidSettings` and `SharedExclusions`. Every message stays as it was. The package extensions are read from the vendor directory `config.vendor-dir` names, where they were read from `vendor/` alone.

- The package requires `bluenostrum/plugin-composer` `^1.1` and reads the `extra` of an installed package through its `Values::map()`, in place of a private copy of it.

- The seventeen rules that each forbade one function or a small set of them are one `ForbiddenFunctionRule(functions, identifier, message)`, which `extension.neon` registers once per former rule. Every identifier and message is unchanged, so an `ignoreErrors` entry or a document naming one still matches; `ForbiddenFunctionRuleTest` fails when the registered functions, identifiers or messages drift. `NoShellExecutionRule` stays its own rule, since it also reports backticks. A project may register `ForbiddenFunctionRule` under `extra.bluenostrum.phpstan.services` to forbid functions of its own.

### Removed

- `NoArrayPushRule`, `NoCallUserFuncRule`, `NoCastFunctionRule`, `NoCompactRule`, `NoDebugStatementRule`, `NoExtractRule`, `NoFuncGetArgsRule`, `NoIsNullRule`, `NoLegacyRandRule`, `NoMysqliExecuteRule`, `NoNoopResourceCloseRule`, `NoParseUrlRule`, `NoSleepRule`, `NoSocketSetTimeoutRule`, `NoTriggerErrorRule`, `NoUnserializeRule` and `NoUtf8EncodeDecodeRule`, replaced by the `ForbiddenFunctionRule` registrations above. Code naming the classes builds the rule with the same arguments instead.

### Fixed

- `ReadonlyClassRule` skips enums, which PHP cannot declare `readonly`, where it reported them.
- `NoAssertInstanceofNarrowingRule` reports `assert($x instanceof Foo)` where `$x` is `object` or `mixed`, and where it is a nullable parent of `Foo`, which it let pass: only a non-null class type was compared with its subtypes. Only the object part of the value's type is compared, so `assert($date instanceof DateTimeImmutable)` after `DateTimeImmutable::createFromFormat()`, which narrows away `false`, stays unreported, as do narrowing to an unknown class and an `instanceof` on a scalar. Code that typed a value `object` and asserted its class now gets `bluenostrum.assert.instanceofNarrowing`: type the value, or use `Assert::isInstanceOf()`.

## [2.3.0] - 2026-11-04

### Added

- `composer phpstan` includes, after the shared `extension.neon`, every extension an installed `bluenostrum/*` package declares under `extra.phpstan.includes` in its own `composer.json`, the key `phpstan/extension-installer` reads, read from `vendor/composer/installed.json`. A package such as `bluenostrum/framework` ships its rules that way, and a project drops its own include of them from `extra.bluenostrum.phpstan.includes`, which now refuses an include a package declares, naming the package. A declared include that is no `.neon` file inside its package, or is missing, stops the command with the package to update or reinstall.

### Changed

- `BuiltInSensitiveParameters` keys the methods by declaring class and then method, apart from the functions, and `isSensitive($callable, $parameter)` becomes `isSensitiveFunctionParameter($function, $parameter)` and `isSensitiveMethodParameter($class, $method, $parameter)`. No generated key is a `Class::method` string any more, so the repository drops its skip of Rector's `UseClassKeywordForClassNameResolutionRector` on the file. `bin/generate-sensitive-parameters` writes the new shape; the marks are unchanged.

## [2.2.0] - 2026-11-04

### Added

- `extension.neon` exempts test classes, the files under `tests/` named `*Test.php`, from declaring the checked exceptions they let escape (`missingType.checkedException`): PHPUnit runs a test method and reports what it throws, so no caller acts on its `@throws`. Every other file, test helpers and fakes under `tests/` included, still declares them under a checked-exception policy, such as the one `bluenostrum/framework`'s extension sets. A project without such a policy never meets the error, so the entry does not report going unmatched.

## [2.1.0] - 2026-11-04

### Added

- `extra.bluenostrum.exclude` in `composer.json`, read by every bluenostrum tool plugin, lists once the paths that hold no code to check: exclusions of `paths`, relative to the root, with only `*` a wildcard, matching within one segment, and the `reason`. `composer phpstan` adds every file or directory they match to `excludePaths`, after the `excludePaths` of `extra.bluenostrum.phpstan`; a directory never excludes a sibling sharing its name, and a name holding `*`, `?`, `[` or `]` is bracketed so PHPStan reads it literally. It refuses, with every problem at once and after those of the other settings, an exclusion with an unknown field or without `paths` or `reason`, a path that is absolute, climbs with `..`, is the whole project or matches nothing, and, one problem per directory, a path that is a layout directory (`bin`, `public`, `src`, `tests`) or matches everything directly inside one, dotfiles included.

## [2.0.0] - 2026-11-04

### Changed

- The package is a Composer plugin providing `composer phpstan`: it writes the repository's `var/phpstan.neon`, from the package's `extension.neon` and the settings under `extra.bluenostrum.phpstan` in `composer.json`, with every path written relative to that file, and runs PHPStan on it with `XDEBUG_MODE=off` and a 2G memory limit. The command line is the package's, so nothing narrows the run; a repository deletes its `phpstan.neon` and its `phpstan` script and allows the plugin in `config.allow-plugins`. The root holds no tool file and `.gitignore` needs no entry, since `var/` is ignored already; an editor points at `var/phpstan.neon`. `extra.bluenostrum.plugin` declares the command and the settings key to `bluenostrum/plugin-captainhook`.
- What a repository added to its `phpstan.neon` moves to `extra.bluenostrum.phpstan` in `composer.json`: `paths` besides `src` and `tests`, `excludePaths` and `ignoreErrors` each scoped to paths with a reason, `stubFiles`, `includes` of `.neon` files under `vendor/bluenostrum/` or the repository's own root `extension.neon`, and `rules` and `services` to add. The command refuses, with every problem at once, settings that would weaken the shared configuration, and writes nothing: an exclusion or ignore without a reason or paths, an ignore without exactly one of identifier and message, a path outside the project, missing, in no analysed path or covering one whole (an ignore may cover all of `tests`, never `src`), a pattern starting at all of one or matching the whole project, an include from anywhere else, and a field or setting it does not know.
- The rules live under `src/Rule/` and their tests under `tests/Rule/`, the fixtures under `tests/Rule/Fixture/`; the namespaces are unchanged.
- `nette/neon` is a runtime requirement, for the generated file.
- The repository itself takes the other tools from the sibling plugins at 2.0, as its consumers do: the scripts and the hand-written `phpcs.xml.dist` and `rector.php` are gone, with the rule fixtures left out under `extra.bluenostrum` instead; its own `phpstan` script runs the package's command on the repository itself, so the hand-written root `phpstan.neon` is gone too, its fixture exclusion moved under `extra.bluenostrum.phpstan`.
- The repository runs Psalm through `bluenostrum/plugin-psalm`: `psalm.xml` is gone, and what it added to the shared configuration lives under `extra.bluenostrum.psalm` in `composer.json`. The plugin brings Psalm 7 itself, so `vimeo/psalm` leaves `require-dev`.
- The repository runs PHPUnit through `bluenostrum/plugin-phpunit`: `phpunit.xml.dist` is gone, its suites and settings live under `extra.bluenostrum.phpunit` in `composer.json`, and the plugin brings PHPUnit itself; `phpunit/phpunit` stays in `require-dev` only because the rules name PHPUnit classes in production code.

### Removed

- `NoWeakenedConfigurationRule`, `AnalysedFileCollector`, `ConfigurationAudit`, `ConfigurationReference`, `bin/generate-configuration-reference` and `composer reference`: with the configuration generated by the package and the settings validated as they are read, there is no weaker configuration left to detect.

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

[Unreleased]: https://github.com/bluenostrum/plugin-phpstan/compare/3.0.0...HEAD
[3.0.0]: https://github.com/bluenostrum/plugin-phpstan/compare/2.8.0...3.0.0
[2.8.0]: https://github.com/bluenostrum/plugin-phpstan/compare/2.7.0...2.8.0
[2.7.0]: https://github.com/bluenostrum/plugin-phpstan/compare/2.6.1...2.7.0
[2.6.1]: https://github.com/bluenostrum/plugin-phpstan/compare/2.6.0...2.6.1
[2.6.0]: https://github.com/bluenostrum/plugin-phpstan/compare/2.5.1...2.6.0
[2.5.1]: https://github.com/bluenostrum/plugin-phpstan/compare/2.5.0...2.5.1
[2.5.0]: https://github.com/bluenostrum/plugin-phpstan/compare/2.4.1...2.5.0
[2.4.1]: https://github.com/bluenostrum/plugin-phpstan/compare/2.4.0...2.4.1
[2.4.0]: https://github.com/bluenostrum/plugin-phpstan/compare/2.3.0...2.4.0
[2.3.0]: https://github.com/bluenostrum/plugin-phpstan/compare/2.2.0...2.3.0
[2.2.0]: https://github.com/bluenostrum/plugin-phpstan/compare/2.1.0...2.2.0
[2.1.0]: https://github.com/bluenostrum/plugin-phpstan/compare/2.0.0...2.1.0
[2.0.0]: https://github.com/bluenostrum/plugin-phpstan/compare/1.32.0...2.0.0
[1.32.0]: https://github.com/bluenostrum/plugin-phpstan/compare/1.31.2...1.32.0
[1.31.2]: https://github.com/bluenostrum/plugin-phpstan/compare/1.31.1...1.31.2
[1.31.1]: https://github.com/bluenostrum/plugin-phpstan/compare/1.31.0...1.31.1
[1.31.0]: https://github.com/bluenostrum/plugin-phpstan/compare/1.30.0...1.31.0
