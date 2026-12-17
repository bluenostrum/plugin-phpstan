# bluenostrum/plugin-phpstan

Custom PHPStan rules: forbidden constructs and functions, no reads of the current date and time
outside a PSR-20 clock, Doctrine mapping names, sensitive parameters, TLS and file permissions, and test discipline. Use them two ways:
include the rule sets you want in your own `phpstan.neon`, or let the `composer phpstan` command
run all of them on a strict shared configuration, at level max with the strictness options and the
upstream PHPStan extensions.

## Before you adopt it

The package is published under the MIT licence. It is opinionated by design:

- The rule sets ask nothing of the project: include one and its rules run at whatever level and
  on whatever paths the project already has.
- `composer phpstan` owns the whole configuration. A project adds paths, scoped ignores and its own rules under
  `extra.bluenostrum.phpstan` in `composer.json`, each ignore with its reason, but no setting
  lowers the level or switches a shared rule off. An existing codebase should expect a long first
  report.
- It works on its own: require it and run `composer phpstan`. With
  `bluenostrum/plugin-captainhook`, it also runs in the shared `composer verify` pipeline and git
  hooks.
- It needs PHP 8.6 and Composer 2.6 or later.

## Installation

```bash
composer require --dev bluenostrum/plugin-phpstan
```

The package is a Composer plugin; allow it in `config.allow-plugins`, through the `bluenostrum/plugin-*` pattern that covers every bluenostrum plugin, and delete the repository's
`phpstan.neon` and its `phpstan` script, which the command replaces. Nothing else changes: the
command writes its file under `var/`, which the project keeps out of git.

```json
"config": {
    "allow-plugins": {
        "bluenostrum/plugin-*": true
    }
}
```

## Rule sets on their own

Each group of rules is a NEON file under `resources/rules/`, holding rules and nothing else: no
level, path or parameter. Include the ones you want from your own `phpstan.neon`:

```neon
includes:
    - vendor/bluenostrum/plugin-phpstan/resources/rules/construct.neon
    - vendor/bluenostrum/plugin-phpstan/resources/rules/doctrine.neon
```

| File | Rules |
|------|-------|
| `construct.neon` | [Constructs](#constructs-construct) |
| `reference.neon` | [References](#references-reference) |
| `cast.neon` | [Casts](#casts-cast) |
| `type.neon` | [Types](#types-type) |
| `naming.neon` | [Naming](#naming-naming) |
| `clock.neon` | [Clock](#clock-clock) |
| `security.neon` | [Security](#security-security) |
| `deprecated.neon` | [Deprecated APIs](#deprecated-apis-deprecated) |
| `suppression.neon` | [Suppressions](#suppressions-suppression) |
| `doctrine.neon` | [Doctrine mapping](#doctrine-mapping-doctrine) |
| `test.neon` | [Tests](#tests-test), and the PHPUnit attributes that silence a test (`#[AllowMockObjectsWithoutExpectations]`, `#[IgnoreDeprecations]`, `#[WithoutErrorHandler]`, `#[CoversNothing]`) |
| `function.neon` | [Forbidden functions](#forbidden-functions) |

The package is a Composer plugin. To use the rule sets without the command, deny the plugin in
`config.allow-plugins` (`"bluenostrum/plugin-phpstan": false`): Composer installs it without
loading it. `extension.neon` is the shared configuration itself, not a rule set; including it takes
all of it, level included, and the project's `phpstan.neon` still names its own paths.
`bluenostrum/plugin-captainhook`'s `doctor` refuses a
`phpstan.neon` at the root, so use the rule sets this way only in a project without that package.

The package requires the upstream extensions the command runs: `phpstan/phpstan-deprecation-rules`,
`phpstan-doctrine`, `phpstan-phpunit`, `phpstan-strict-rules`, `phpstan-symfony`,
`phpstan-webmozart-assert` and `tomasvotruba/type-coverage`. The rule sets need none of them, and
nothing includes them unless the project does. `phpstan/extension-installer` includes every
installed extension on its own, though; a project using it that wants the rule sets alone lists
the extensions it does not want under its ignore list:

```json
"extra": {
    "phpstan/extension-installer": {
        "ignore": [
            "phpstan/phpstan-deprecation-rules",
            "phpstan/phpstan-doctrine",
            "phpstan/phpstan-phpunit",
            "phpstan/phpstan-strict-rules",
            "phpstan/phpstan-symfony",
            "phpstan/phpstan-webmozart-assert",
            "tomasvotruba/type-coverage"
        ]
    }
}
```

## Usage

```bash
composer phpstan
```

The command writes `var/phpstan.neon` from the package's `extension.neon` and the project's
settings in `composer.json`, then runs PHPStan on it from the root, with `XDEBUG_MODE=off` and a
2G memory limit. Nothing on the command line is the project's, so nothing narrows the run. The
root holds no tool file: the generated file lives under `var/`, with its paths written relative to
itself, and is rewritten on every run, so do not edit it; point an editor's PHPStan integration at
`var/phpstan.neon`, after one run of the command.

The command analyses `src/` and `tests/`, whichever the project has, then the settings' `paths`.
`extension.neon` sets `level: max` and keeps the cache in `var/phpstan/`, against the working
directory; turns on the strictness options level max
leaves off; includes every rule set under `resources/rules/` and the upstream PHPStan extensions (deprecation,
doctrine, phpunit, strict, symfony, webmozart-assert). Under a checked-exception policy, such as
`bluenostrum/framework`'s, it exempts test classes, every `*Test.php` file under `tests/`, from
declaring the exceptions they let escape: PHPUnit runs them, so no caller acts on their `@throws`.
Helpers and fakes under `tests/` still declare theirs.

After it, the file includes the extensions the project names under `includes` (below), and nothing
else: an installed package's `extra.phpstan.includes`, the key `phpstan/extension-installer` reads,
is not followed, so a dependency cannot change what a project runs. A package shipping rules to
the projects requiring it, such as `bluenostrum/framework`, documents the include to add.

## Settings

What a project adds goes under `extra.bluenostrum.phpstan` in `composer.json`:

```json
"extra": {
    "bluenostrum": {
        "phpstan": {
            "paths": ["bin", "public"],
            "excludePaths": [
                {
                    "paths": ["tests/Fixture/*"],
                    "reason": "The fixtures hold the code the rule tests report."
                }
            ],
            "ignoreErrors": [
                {
                    "identifier": "argument.type",
                    "paths": ["tests/Legacy/ClientTest.php"],
                    "reason": "The test proves the client rejects what its signature forbids."
                }
            ],
            "stubFiles": ["resources/stubs/symfony.php"],
            "includes": ["vendor/bluenostrum/framework/extension.neon"],
            "rules": ["App\\PhpStan\\NoDateTimeRule"],
            "services": [
                {
                    "class": "Bluenostrum\\PhpStan\\Rule\\BuildingBlock\\FinalClassRule",
                    "arguments": {"identifier": "app.finalClass"}
                }
            ]
        }
    }
}
```

| Setting | Holds |
|---|---|
| `paths` | Paths analysed besides `src` and `tests`, which are analysed wherever they exist; relative to the root, each must exist and lie outside the paths analysed already |
| `excludePaths` | Exclusions, each the `paths` PHPStan leaves alone and the `reason` it cannot analyse the code there; a path or pattern starts strictly inside an analysed path (`tests/Fixture/*`, not `tests` or `tests/*`) |
| `ignoreErrors` | Ignores, each an `identifier` or a `message` (one of the two), the `paths` it is scoped to and the `reason` the error cannot be fixed there; a path may cover all of `tests`, never all of `src` |
| `stubFiles` | Stub files, relative to the root; each must exist |
| `includes` | PHPStan extensions to include, `.neon` files relative to the root: a package's under `vendor/`, such as `vendor/larastan/larastan/extension.neon`, or the project's own; each must exist and set no parameter the shared configuration owns, nor may any file it includes |
| `rules` | Rule classes added to `rules:` |
| `services` | Rule services added to `services:`, each a `class` with its `arguments`, tagged `phpstan.rules.rule` |

The command refuses, with every problem at once, settings that would weaken the shared
configuration, and writes nothing:

- An exclusion or ignore without `reason` or `paths`; an ignore with both an identifier and a
  message, or neither.
- A path that is absolute, climbs out with `..`, does not exist, lies in no analysed path or
  covers one whole; a pattern that starts at all of one (`src/*`) or matches the whole project
  (`*.php`).
- An include that is no `.neon` file, or that sets, itself or through a file it includes, a
  parameter the shared configuration owns: one `extension.neon` sets (`level`, `tmpDir`, the
  strictness options, `ignoreErrors`, `type_coverage`), `paths`, `excludePaths` or `strictRules`. An
  extension's parameters of its own, such as `bootstrapFiles` or `exceptions`, are taken. Every
  include is followed as PHPStan follows it, against the including file's directory with
  `%currentWorkingDirectory%` and `%rootDir%` resolved; one naming any other parameter is refused,
  since its file cannot be checked.
- An include reaching `extension.neon` or a rule set of this package, which `composer phpstan`
  includes already: its rules would run twice.
- A field or setting it does not know.

Nothing a setting can say switches a shared rule or check off: the level, the strictness options,
the shared rules and the upstream extensions are not settings.

### Paths no tool checks

A path that holds no code to check, such as fixtures, generated files or a test project, goes
once under `extra.bluenostrum.exclude`, which every bluenostrum tool plugin reads, instead of once
per tool:

```json
"extra": {
    "bluenostrum": {
        "exclude": [
            {
                "paths": ["tests/Fixture", "resources/generated/*.php"],
                "reason": "Fixtures and generated code hold nothing to check."
            }
        ]
    }
}
```

Each exclusion holds `paths`, relative to the root, and the `reason` they hold no code to check.
Only `*` is a wildcard, matching any characters within one path segment, never across `/`; a `?`
or `[` stands for itself. A directory excludes what lies below it, never a sibling sharing its
name: `tests/Fixture` leaves `tests/FixtureTest.php` and `tests/Fixtures/` alone.

Every file or directory a path matches is added to `excludePaths`, after the `excludePaths` of
`extra.bluenostrum.phpstan`, which keep working alongside. A name holding `*`, `?`, `[` or `]`,
which PHPStan would read as a pattern, is written with those characters bracketed.

The command refuses, after the problems of the other settings:

- An `exclude` that is no list, an exclusion that is no object of `paths` and `reason`, one
  without either or with a field it does not know, and a path or reason that is blank.
- A path that is absolute or climbs out with `..`, is the whole project (`.`), or matches nothing.
- A path that covers a layout directory, `bin`, `public`, `src` or `tests`, one problem each:
  one that is the directory, or matches every file and directory directly inside it, dotfiles
  included (`src/*`, or `src/*.php` when `src` holds PHP files only).

## Rules included automatically

These rules are registered by `extension.neon` and apply to every project running `composer phpstan`. Each section names the namespace under `Bluenostrum\PhpStan\Rule` its rules live in. Their error identifiers follow it, as `bluenostrum.<namespace>.<what>` (`bluenostrum.construct.else`, `bluenostrum.doctrine.tableName`); the forbidden functions are `bluenostrum.function.<name>`.

### Constructs (`Construct`)

| Rule | What it enforces |
|------|-----------------|
| `NoShellExecutionRule` | Forbids shell execution: backticks, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen` |
| `NoDieRule` | Forbids `die()` and `exit()` — throw exceptions instead |
| `NoEchoRule` | Forbids `echo` |
| `NoPrintRule` | Forbids `print` |
| `NoElseRule` | Forbids `else` — use early returns instead |
| `NoElseIfRule` | Forbids `elseif` — use early returns instead |
| `NoSwitchRule` | Forbids `switch` statements — use `match` expressions instead |
| `NoGotoRule` | Forbids `goto` |
| `NoEvalRule` | Forbids `eval()` |
| `NoEmptyRule` | Forbids `empty()` — use explicit comparisons instead |
| `NoIssetRule` | Forbids `isset()` — use explicit null comparisons instead |
| `NoEmptyCatchRule` | Forbids empty catch blocks — handle, log, or re-throw |
| `NoErrorSuppressionRule` | Forbids the `@` error suppression operator |
| `NoGlobalKeywordRule` | Forbids `global $var` — inject dependencies instead |
| `NoSuperglobalRule` | Forbids `$_GET`, `$_POST`, `$_SERVER`, `$_ENV`, `$_REQUEST`, `$_FILES`, `$_COOKIE`, `$_SESSION`, `$GLOBALS` |
| `NoStringInterpolationRule` | Forbids string interpolation (`"Hello $name"`) — use `sprintf()` instead |
| `NoMagicMethodRule` | Forbids `__get`, `__set`, `__call`, `__callStatic`, `__isset`, `__unset`, `__sleep`, `__wakeup` |
| `NoStaticPropertyRule` | Forbids static properties — avoid mutable shared state |
| `NoAnonymousClassRule` | Forbids anonymous classes — use named classes instead |

### References (`Reference`)

| Rule | What it enforces |
|------|-----------------|
| `NoArrayItemByReferenceRule` | Forbids array items and destructuring targets by reference (`[&$a]`, `['k' => &$a]`, `[&$a] = $b`) |
| `NoAssignByReferenceRule` | Forbids assignment by reference (`$a = &$b`) — copy the value or pass it explicitly |
| `NoClosureUseByReferenceRule` | Forbids closure `use (&$x)` — return the value or pass it as an argument |
| `NoForeachByReferenceRule` | Forbids `foreach ($a as &$v)` — the reference outlives the loop |
| `NoParameterPassedByReferenceRule` | Forbids by-reference parameters (`&$x`) in functions, methods and closures — return the new value instead |
| `NoReturnByReferenceRule` | Forbids functions, methods and closures returning by reference (`function &name()`) |

### Casts (`Cast`)

| Rule | What it enforces |
|------|-----------------|
| `NoCastToArrayRule` | Forbids `(array)` cast — use explicit array construction instead |
| `NoCastToObjectRule` | Forbids `(object)` cast — use a typed class instead |
| `NoNonCanonicalCastRule` | Forbids `(integer)`, `(boolean)`, `(double)`, `(binary)` — use `(int)`, `(bool)`, `(float)`, `(string)` instead |

### Types (`Type`)

| Rule | What it enforces |
|------|-----------------|
| `DateTimeImmutableOnlyRule` | Forbids `DateTime` and `DateTimeInterface` — only `DateTimeImmutable` allowed |
| `DeclareStrictTypesRule` | Requires `declare(strict_types=1)` in every file |
| `EnumBackedTypeRule` | Requires all enums to be backed by `string` or `int` |
| `NoAssertInstanceofNarrowingRule` | Forbids `assert($x instanceof Foo)` narrowing a parent type, `object` or `mixed` (nullable or not) to a class — `assert()` may be disabled in production; use `Assert::isInstanceOf()` or type the value |
| `RequiredDollarEndOnlyRule` | Requires the `D` modifier on constant regexes ending in an unescaped `$` — passed to `preg_match()`/`preg_match_all()`/`preg_grep()`, to Webmozart `Assert::regex()` (and its `nullOr`/`all` variants), or declared as a `PATTERN`/`*_PATTERN` class constant. Without `D`, `$` also matches before a trailing newline, so `/^\d+$/` accepts `"123\n"`; add `D` or anchor with `\z`. Patterns with the `m` modifier are exempt |

### Naming (`Naming`)

| Rule | What it enforces |
|------|-----------------|
| `NoAbstractPrefixRule` | Forbids `Abstract` prefix on abstract classes — the `abstract` keyword is sufficient |
| `NoInterfaceSuffixRule` | Forbids `Interface` suffix on interfaces |

### Clock (`Clock`)

| Rule | What it enforces |
|------|-----------------|
| `NoImplicitNowRule` | Forbids `new DateTimeImmutable()` (or any class implementing `DateTimeInterface`) with no argument, `null`, the empty string, or a constant string without a year — `'now'`, `'today'`, `'+1 day'`, `'12:00'`, `'next monday'`, `'1 January'` — since PHP takes the date from the system clock; a string with a year passes, relative parts included (`'2026-01-01 +1 day'`), as does one PHP rejects; inject a PSR-20 `ClockInterface` or pass the instant. A class implementing `Psr\Clock\ClockInterface` is exempt: it has to read the clock somewhere |

### Security (`Security`)

| Rule | What it enforces |
|------|-----------------|
| `NoWeakHashAlgorithmRule` | Forbids a constant `md2`, `md4`, `md5`, `sha1`, `crc32`, `crc32b`, `crc32c` or `adler32` algorithm (any case) given to `hash()`, `hash_file()`, `hash_hmac()`, `hash_hmac_file()`, `hash_init()` or `hash_pbkdf2()`, positionally or as `algo:` — `hash('md5', $x)` is `md5($x)`; use `sha256` or stronger, or `password_hash()` for passwords. An algorithm PHPStan cannot resolve passes |
| `NoDisabledTlsVerificationRule` | Forbids switching TLS certificate verification off in an options array: `'verify_peer'`, `'verify_peer_name'`, `'verify_host'` or Guzzle's `'verify'` set to `false`, or `CURLOPT_SSL_VERIFYPEER`, `CURLOPT_SSL_VERIFYHOST` (and their `CURLOPT_PROXY_` forms) set to `false` or `0` — for `curl_setopt_array()`, stream contexts and HTTP clients. The client then accepts any certificate, so anyone on the path can impersonate the server; trust the certificate through the CA bundle. Values PHPStan cannot resolve pass |
| `NoDisabledCurlTlsVerificationRule` | The same, for `curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false)` and its siblings |
| `NoPermissiveFilePermissionsRule` | Forbids `chmod()` and `mkdir()` with a constant mode that lets every user write (`0o777`, `0o666`, anything with the `0o002` bit), and `umask()` with a mask that does not clear that bit (`umask(0)`) — grant the owner and the group only (`0o640` for a file, `0o750` for a directory). `mkdir()` without a mode is not reported |
| `SensitiveParameterForwardingRule` | Requires `#[\SensitiveParameter]` on a parameter passed as is into a `#[\SensitiveParameter]` parameter — PHP redacts trace arguments per frame, so an unmarked caller leaks the value. Only a parameter variable passed directly is followed; closure parameters are skipped. Built-in callees are matched against what PHP core marks (e.g. `password_hash($password)`, `hash_hmac($key)`, `PDO::__construct($password)`), including inherited methods and user subclasses |
| `SensitiveParameterInheritanceRule` | Requires a method to keep `#[\SensitiveParameter]` on every parameter its parent class or an interface marks, matched by position — PHP does not inherit the attribute. Constructors are compared with interfaces only; private parent methods are skipped |

### Deprecated APIs (`Deprecated`)

| Rule | What it enforces |
|------|-----------------|
| `NoHttpResponseHeaderRule` | Forbids `$http_response_header` — use an HTTP client instead |
| `NoSetAccessibleRule` | Forbids `ReflectionMethod/Property::setAccessible()` — no-op since PHP 8.1, remove the call |

### Suppressions (`Suppression`)

| Rule | What it enforces |
|------|-----------------|
| `NoInfectionSuppressionRule` | Forbids `@infection-ignore` annotations |
| `NoPhpcsSuppressionRule` | Forbids `phpcs:ignore`, `phpcs:disable`, `@phpcsSuppress` |
| `NoPhpstanSuppressionRule` | Forbids `@phpstan-ignore`, `@phpstan-ignore-line`, `@phpstan-ignore-next-line`; its errors cannot be ignored, inline or in `ignoreErrors` |
| `NoPsalmSuppressionRule` | Forbids `@psalm-suppress` annotations |

### Doctrine mapping (`Doctrine`)

| Rule | What it enforces |
|------|-----------------|
| `NoEagerFetchRule` | Forbids `fetch: 'EAGER'` (named or positional, any case) on `#[ManyToOne]`, `#[OneToOne]`, `#[OneToMany]` and `#[ManyToMany]` — an eager association is loaded with every read of its owner and chains through the associations of the associated entities; leave it lazy and fetch-join it in the query that needs it |
| `NoImplicitIndexRule` | Forbids `#[Column(unique: true)]` and the deprecated `#[Table(indexes: …)]`/`#[Table(uniqueConstraints: …)]` — the flag yields a `UNIQ_<hash>` index and neither form is visible to the index name rules; declare `#[Index]`/`#[UniqueConstraint]` on the class instead |
| `NoOwningOneToOneRule` | Forbids an owning `#[OneToOne]` whose single join column no declared `#[UniqueConstraint]` spans exactly — Doctrine forces the column unique and backs it with a `UNIQ_<hash>` index, which the schema tool drops only for a declared constraint on that column alone; declare one (on the entity or a mapped superclass, by `columns` or by `fields` naming the property), or map the association as `#[ManyToOne]` under one. `mappedBy` sides, `#[Id]` associations and composite join columns are exempt |
| `RequiredForeignKeyIndexRule` | Requires the join column(s) of every owning `#[ManyToOne]`/`#[OneToOne]` of an `#[Entity]` to lead a declared `#[Index]` or `#[UniqueConstraint]` (by `columns`, or by `fields` naming the property) on the entity or a parent, unless the association is the first `#[Id]`; forbids `#[JoinColumn(unique: true)]` in favour of a named `#[UniqueConstraint]` — Doctrine otherwise adds a hash-based `IDX_`/`UNIQ_` index on the join column. Unnamed join columns default to `<property>_id`; column names are compared ignoring case, quotes and underscores. Mapped-superclass associations are checked on each entity; join tables are out of reach of the mapping |
| `RequiredForeignKeyNameRule` | Requires a non-empty `foreignKeyName` on one `#[JoinColumn]` of every owning `#[ManyToOne]`/`#[OneToOne]`, and `foreignKeyName` plus `inverseForeignKeyName` on every `#[JoinTable]` (on the attribute or on a nested `new JoinColumn(...)`); an owning association without its `#[JoinColumn]`/`#[JoinTable]` is flagged too, `mappedBy` sides are ignored — Doctrine otherwise autogenerates a hash-based `FK_` name with the same drawbacks |
| `RequiredIndexNameRule` | Requires a non-empty `name` on `#[Index]` and `#[UniqueConstraint]` (named argument or positional string) — Doctrine otherwise autogenerates a hash-based `IDX_`/`UNIQ_` name that changes with the table or columns, breaks schema diffs and cannot be referenced from code |
| `RequiredJoinTableNameRule` | Requires a non-empty `name` on the `#[JoinTable]` of every owning `#[ManyToMany]` (a missing `#[JoinTable]` is flagged too; `mappedBy` sides are ignored) — Doctrine otherwise derives the join table name from the two table names, so renaming either table silently renames the join table |
| `RequiredSequenceNameRule` | Requires `#[GeneratedValue]` with the `SEQUENCE` strategy to be paired with a `#[SequenceGenerator]` carrying a non-empty `sequenceName`, and every `#[SequenceGenerator]` to name its sequence — Doctrine otherwise derives `<table>_<column>_seq`, which a rename of either changes silently. `AUTO` (the default) is left to the platform |
| `RequiredTableNameRule` | Requires every `#[Entity]` to declare `#[Table]` with a non-empty `name` — Doctrine otherwise derives the table from the class name, so a rename or a move of the class silently renames the table. An entity extending another `#[Entity]` (single-table inheritance) is skipped; the child of a `#[MappedSuperclass]` is checked |

### Tests (`Test`)

| Rule | What it enforces |
|------|-----------------|
| `NoTestImportRule` | Forbids production code (outside a `Tests` namespace segment) from `use`-importing test code (a name with a `Tests` segment, the namespace `tests/` maps to) |
| `NoInheritedAssertCallRule` | Requires `PHPUnit\Framework\Assert::assertX()` — forbids calling assertions inherited from `Assert` via `$this->`, `self::`, `static::`, or `parent::`; assert-prefixed helpers declared elsewhere are unaffected |
| `RequiredTestDoxRule` | Requires `#[TestDox]` with a non-empty sentence on every test method of a `TestCase` subclass (`test`-prefixed or `#[Test]`-marked, abstract bases included); a class-level `#[TestDox]` does not count, and nothing about the wording is enforced |

### Forbidden functions

One `BuildingBlock\ForbiddenFunctionRule` per identifier, registered in `extension.neon`; a call is matched by its name case-insensitively.

| Identifier | Forbids |
|------------|---------|
| `bluenostrum.function.arrayPush` | `array_push()` — use `$array[] = $value` instead |
| `bluenostrum.function.callUserFunc` | `call_user_func()`, `call_user_func_array()`, `forward_static_call()`, `forward_static_call_array()` — use first-class callables instead |
| `bluenostrum.function.castFunction` | `intval()`, `floatval()`, `strval()`, `boolval()`, `settype()` — use explicit type casts instead |
| `bluenostrum.function.clock` | `time()`, `microtime()`, `date()`, `gmdate()`, `idate()`, `mktime()`, `gmmktime()`, `strtotime()`, `date_create()`, `date_create_immutable()`, `getdate()`, `localtime()`, `gettimeofday()`, `strftime()`, `gmstrftime()` — inject a PSR-20 `ClockInterface` instead; a class implementing `Psr\Clock\ClockInterface` is exempt |
| `bluenostrum.function.compact` | `compact()` — use explicit arrays instead |
| `bluenostrum.function.debug` | `dd()`, `dump()`, `var_dump()`, `print_r()`, `var_export()`, `debug_backtrace()`, `debug_print_backtrace()`, `debug_zval_dump()` |
| `bluenostrum.function.environment` | `setlocale()`, `error_log()` — process-wide state; set it at the entry point or inject the value. `getenv()`, `putenv()`, `ini_set()`, `set_error_handler()`, `set_exception_handler()`, `error_reporting()` and `date_default_timezone_set()` belong with them but are not registered yet: they fire widely in test code and entry points, so a project may wire them itself as a `ForbiddenFunctionRule` |
| `bluenostrum.function.extract` | `extract()` — use explicit variable assignments |
| `bluenostrum.function.funcGetArgs` | `func_get_args()`, `func_get_arg()`, `func_num_args()` — use variadic parameters instead |
| `bluenostrum.function.getDefinedVars` | `get_defined_vars()` — use explicit variables instead |
| `bluenostrum.function.gettype` | `gettype()` — use `get_debug_type()` instead |
| `bluenostrum.function.infoDisclosure` | `phpinfo()`, `highlight_file()`, `show_source()`, `php_uname()` — they disclose information about the server or its source |
| `bluenostrum.function.isNull` | `is_null()` — use `=== null` instead |
| `bluenostrum.function.legacyAlias` | `join()`, `chop()`, `sizeof()`, `pos()`, `key_exists()`, `strchr()`, `doubleval()`, `is_integer()`, `is_long()`, `is_double()`, `is_writeable()`, `fputs()`, `diskfreespace()`, `socket_set_timeout()` — use the canonical function instead |
| `bluenostrum.function.legacyRand` | `rand()`, `mt_rand()`, `srand()`, `mt_srand()`, `lcg_value()`, `getrandmax()`, `mt_getrandmax()`, `openssl_random_pseudo_bytes()` — use `random_int()` or `random_bytes()` instead |
| `bluenostrum.function.libxmlDisableEntityLoader` | `libxml_disable_entity_loader()`, deprecated and a no-op since PHP 8.0 — remove the call |
| `bluenostrum.function.mail` | `mail()` — use the Symfony Mailer component instead |
| `bluenostrum.function.mysqliExecute` | `mysqli_execute()`, deprecated in PHP 8.5 — use `mysqli_stmt_execute()` instead |
| `bluenostrum.function.noopResourceClose` | `curl_close()`, `curl_share_close()`, `xml_parser_free()`, `finfo_close()`, `imagedestroy()`, `openssl_free_key()`, `openssl_pkey_free()`, `openssl_x509_free()`, no-ops deprecated in PHP 8.0 or 8.5 — remove the call |
| `bluenostrum.function.output` | `printf()`, `vprintf()` — return the string or write it to a stream instead; `fprintf()` is allowed, since it writes to any stream |
| `bluenostrum.function.parseUrl` | `parse_url()` — use the Uri extension (`Uri\Rfc3986Uri`) instead |
| `bluenostrum.function.randomizer` | `shuffle()`, `array_rand()`, `str_shuffle()` — use `Random\Randomizer` instead |
| `bluenostrum.function.sleep` | `sleep()`, `usleep()`, `time_nanosleep()`, `time_sleep_until()` |
| `bluenostrum.function.triggerError` | `trigger_error()` — throw an exception instead |
| `bluenostrum.function.uniqid` | `uniqid()` — predictable, use `random_bytes()` or a UUID instead |
| `bluenostrum.function.unserialize` | `unserialize()` — use `json_decode()` instead |
| `bluenostrum.function.utf8EncodeDecode` | `utf8_encode()` / `utf8_decode()` — use `mb_convert_encoding()` instead |
| `bluenostrum.function.weakHash` | `md5()`, `sha1()`, `md5_file()`, `sha1_file()`, `crc32()`, `crypt()` — use `hash()` with a stronger algorithm, or `password_hash()` for passwords |

## Building block rules (`BuildingBlock`)

These are parameterized rules not auto-registered — they are used to compose higher-level rules or can be registered directly as services under `extra.bluenostrum.phpstan.services` in your project's `composer.json`:

| Rule | What it enforces |
|------|-----------------|
| `FinalClassRule` | Class must be `final` |
| `ReadonlyClassRule` | Class must be `readonly` |
| `PrivatePropertyRule` | All properties must be `private` |
| `ProtectedPropertyRule` | No `public` properties allowed |
| `ForbiddenSuffixRule` | Class name must not end with specific suffixes (compared case-insensitively, so `CreateUserHANDLER` is reported for `Handler`) |
| `RequiredAttributeRule` | Concrete class must declare a specific attribute (matched by canonical class name via PHPStan reflection, so a miscased reference to the attribute satisfies it) |
| `ForbiddenFunctionRule` | Calls to the given lowercased functions are reported, matched case-insensitively, with the given identifier and a message whose `%s` receives the function's name; `extension.neon` registers it once per forbidden-function identifier |
| `AttributeTargetRule` | A class carrying a specific attribute (or any attribute extending/implementing it) must implement a given interface; abstract classes, interfaces and traits carrying it are always reported, since attributes are not inherited. Register one instance per attribute |
| `NoAssertIsTypeRule` | In classes matching the given namespace patterns, forbids `assert(is_numeric()/is_string()/is_int()/is_array())` on a `mixed`-typed value — `assert()` may be disabled in production; use Webmozart `Assert::` instead |
| `InterfaceConstraintRule` | Applies a rule only to classes implementing a specific interface |
| `CompositeRule` | Combines multiple rules into one |

## Architecture boundaries (`Architecture`)

Not auto-registered — wire them with your own matrix.

| Rule | What it enforces |
|------|-----------------|
| `ModuleBoundaryRule` | A module dependency graph within a modular monolith: a module (first namespace segment under the configured root) may import another governed module only along an explicitly allowed edge |
| `VendorBoundaryRule` | Which vendor namespaces each module may import: prefixes match whole segments, dev namespaces (default segment `Tests`) additionally get the dev allowlists, known debt is exempted per FQCN |

## Configuration example

```json
"extra": {
    "bluenostrum": {
        "phpstan": {
            "services": [
                {
                    "class": "Bluenostrum\\PhpStan\\Rule\\BuildingBlock\\FinalClassRule",
                    "arguments": {"identifier": "app.finalClass"}
                }
            ]
        }
    }
}
```

`composer phpstan` writes it to `var/phpstan.neon` as a service tagged `phpstan.rules.rule`.

## With plugin-captainhook

`extra.bluenostrum.plugin` in this package's `composer.json` declares the command and the
settings key to `bluenostrum/plugin-captainhook`, whose `verify` runs `composer phpstan`.
The command takes an optional Composer `ProcessExecutor`: a test runs it in process with one that
captures PHPStan's output, since coverage follows no child process; Composer's own runs PHPStan
otherwise.
