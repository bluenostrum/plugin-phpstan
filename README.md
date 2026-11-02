# bluenostrum/plugin-phpstan

Custom PHPStan rules for enforcing bluenostrum architectural patterns: CQRS message immutability, handler structure, clock/UUID abstraction, transaction boundaries, and more.

## Installation

```bash
composer require --dev bluenostrum/plugin-phpstan
```

The extension is auto-registered via PHPStan's `composer.json` `extra.phpstan.includes`.

`extension.neon` sets `level: max`, analyses `src/` and `tests/` and keeps its
cache in `var/phpstan/`, all against the working directory, so run PHPStan from the project root.
A project's `phpstan.neon` lists only the other paths it analyses (`bin`, `public`,
`resources/migrations`): PHPStan appends them, and listing `src` or `tests` again analyses them
twice.

### The configuration is enforced

`NoWeakenedConfigurationRule` fails the analysis when the configuration PHPStan runs with is weaker
than this one, with errors that cannot be ignored or baselined, reported on the project's
`phpstan.neon`. It compares what PHPStan actually runs, after every include, override and
command-line option, with a standard taken from a PHPStan run on this package's `extension.neon`
alone (`src/ConfigurationReference.php`):

- **Rules:** every rule of the reference runs, as many times. A lower level, a strict rule switched
  off or an extension left out drops rules and is reported; more rules are fine, and a rule class
  the installed PHPStan or extension does not have is not missed.
- **Parameters:** every parameter keeps the reference's value, PHPStan's defaults included, except
  those of the machine, the run or the project (paths, caches, the PHP version, Doctrine and
  Symfony wiring), or moves to a stricter one: a higher number (`type_coverage`), level 10 for
  `max`, any value where the reference has none, and true for options that only add checks
  (`featureToggles`, `exceptions.check`, `type_perfect`, and a few more). A parameter the
  installed PHPStan or extension does not have is not held.
- **Lists that switch checks off:** `universalObjectCratesClasses`, the unchecked exceptions, the
  early-terminating calls, `dynamicConstantNames`, `additionalConstructors` and the
  property-always tags add nothing to the reference's entries.
- **Ignores and paths:** no `ignoreErrors` entry without `path`/`paths`, with a baseline's
  `count`, with `reportUnmatched: false`, or covering all of `src/`; `src/` and `tests/`
  analysed, and `excludePaths` covering neither. Coverage is decided the way PHPStan matches
  paths, so `*.php`, `**`, `*/src/*` or an optional `src (?)` cover `src/` as plainly as `src`.

Scoped ignores and excludes stay allowed: an identifier ignored for `tests/*`, a fixture directory
excluded. Not checked here: the paths a run is given on the command line (`phpstan analyse
src/Rule` while iterating), `stubFiles`, `bootstrapFiles` and `scanFiles`, and inline
`@phpstan-ignore` comments.

## Rules included automatically

These rules are registered by `extension.neon` and apply to any project using this package.

### Forbidden constructs

| Rule | What it enforces |
|------|-----------------|
| `NoShellExecutionRule` | Forbids shell execution: backticks, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen` |
| `NoCompactRule` | Forbids `compact()` — use explicit arrays instead |
| `NoDebugStatementRule` | Forbids `var_dump`, `print_r`, `dd`, `dump`, `debug_backtrace`, etc. |
| `NoDieRule` | Forbids `die()` and `exit()` — throw exceptions instead |
| `NoEchoRule` | Forbids `echo` |
| `NoElseRule` | Forbids `else` — use early returns instead |
| `NoElseIfRule` | Forbids `elseif` — use early returns instead |
| `NoEmptyCatchRule` | Forbids empty catch blocks — handle, log, or re-throw |
| `NoEmptyRule` | Forbids `empty()` — use explicit comparisons instead |
| `NoErrorSuppressionRule` | Forbids the `@` error suppression operator |
| `NoEvalRule` | Forbids `eval()` |
| `NoExtractRule` | Forbids `extract()` — use explicit variable assignments |
| `NoGlobalKeywordRule` | Forbids `global $var` — inject dependencies instead |
| `NoGotoRule` | Forbids `goto` |
| `NoIssetRule` | Forbids `isset()` — use explicit null comparisons instead |
| `NoPrintRule` | Forbids `print` |
| `NoSleepRule` | Forbids `sleep()`, `usleep()`, `time_nanosleep()`, `time_sleep_until()` |
| `NoStringInterpolationRule` | Forbids string interpolation (`"Hello $name"`) — use `sprintf()` instead |
| `NoSwitchRule` | Forbids `switch` statements — use `match` expressions instead |

### Legacy function replacements

| Rule | What it enforces |
|------|-----------------|
| `NoArrayPushRule` | Forbids `array_push()` — use `$array[] = $value` instead |
| `NoCallUserFuncRule` | Forbids `call_user_func()` / `call_user_func_array()` — use first-class callables instead |
| `NoCastFunctionRule` | Forbids `intval()`, `floatval()`, `strval()`, `boolval()`, `settype()` — use explicit type casts instead |
| `NoFuncGetArgsRule` | Forbids `func_get_args()`, `func_get_arg()`, `func_num_args()` — use variadic parameters instead |
| `NoIsNullRule` | Forbids `is_null()` — use `=== null` instead |
| `NoLegacyRandRule` | Forbids `rand()`, `mt_rand()`, `srand()`, `mt_srand()` — use `random_int()` or `random_bytes()` instead |
| `NoParseUrlRule` | Forbids `parse_url()` — use the Uri extension (`Uri\Rfc3986Uri`) instead |
| `NoTriggerErrorRule` | Forbids `trigger_error()` — throw an exception instead |
| `NoUnserializeRule` | Forbids `unserialize()` — use `json_decode()` instead |
| `NoUtf8EncodeDecodeRule` | Forbids `utf8_encode()` / `utf8_decode()` — use `mb_convert_encoding()` instead |

### Cast restrictions

| Rule | What it enforces |
|------|-----------------|
| `NoCastToArrayRule` | Forbids `(array)` cast — use explicit array construction instead |
| `NoCastToObjectRule` | Forbids `(object)` cast — use a typed class instead |
| `NoNonCanonicalCastRule` | Forbids `(integer)`, `(boolean)`, `(double)`, `(binary)` — use `(int)`, `(bool)`, `(float)`, `(string)` instead |

### Naming conventions

| Rule | What it enforces |
|------|-----------------|
| `NoAbstractPrefixRule` | Forbids `Abstract` prefix on abstract classes — the `abstract` keyword is sufficient |
| `NoAnonymousClassRule` | Forbids anonymous classes — use named classes instead |
| `NoInterfaceSuffixRule` | Forbids `Interface` suffix on interfaces |

### Type safety

| Rule | What it enforces |
|------|-----------------|
| `DateTimeImmutableOnlyRule` | Forbids `DateTime` and `DateTimeInterface` — only `DateTimeImmutable` allowed |
| `DeclareStrictTypesRule` | Requires `declare(strict_types=1)` in every file |
| `EnumBackedTypeRule` | Requires all enums to be backed by `string` or `int` |
| `NoMagicMethodRule` | Forbids `__get`, `__set`, `__call`, `__callStatic`, `__isset`, `__unset`, `__sleep`, `__wakeup` |
| `NoStaticPropertyRule` | Forbids static properties — avoid mutable shared state |
| `RequiredDollarEndOnlyRule` | Requires the `D` modifier on constant regexes ending in an unescaped `$` — passed to `preg_match()`/`preg_match_all()`/`preg_grep()`, to Webmozart `Assert::regex()` (and its `nullOr`/`all` variants), or declared as a `PATTERN`/`*_PATTERN` class constant. Without `D`, `$` also matches before a trailing newline, so `/^\d+$/` accepts `"123\n"`; add `D` or anchor with `\z`. Patterns with the `m` modifier are exempt |

### PHP 8.5 deprecation enforcement

| Rule | What it enforces |
|------|-----------------|
| `NoHttpResponseHeaderRule` | Forbids `$http_response_header` — use an HTTP client instead |
| `NoMysqliExecuteRule` | Forbids `mysqli_execute()` — use `mysqli_stmt_execute()` instead |
| `NoNoopResourceCloseRule` | Forbids `curl_close()`, `curl_share_close()`, `xml_parser_free()`, `finfo_close()`, `imagedestroy()` — no-ops, remove the call |
| `NoSetAccessibleRule` | Forbids `ReflectionMethod/Property::setAccessible()` — no-op since PHP 8.1, remove the call |
| `NoSocketSetTimeoutRule` | Forbids `socket_set_timeout()` — use `stream_set_timeout()` instead |

### Cross-tool enforcement

| Rule | What it enforces |
|------|-----------------|
| `NoInfectionSuppressionRule` | Forbids `@infection-ignore` annotations |
| `NoPhpcsSuppressionRule` | Forbids `phpcs:ignore`, `phpcs:disable`, `@phpcsSuppress` |
| `NoPsalmSuppressionRule` | Forbids `@psalm-suppress` annotations |

### Doctrine mapping

| Rule | What it enforces |
|------|-----------------|
| `NoImplicitIndexRule` | Forbids `#[Column(unique: true)]` and the deprecated `#[Table(indexes: …)]`/`#[Table(uniqueConstraints: …)]` — the flag yields a `UNIQ_<hash>` index and neither form is visible to the index name rules; declare `#[Index]`/`#[UniqueConstraint]` on the class instead |
| `NoOwningOneToOneRule` | Forbids an owning `#[OneToOne]` whose single join column no declared `#[UniqueConstraint]` spans exactly — Doctrine forces the column unique and backs it with a `UNIQ_<hash>` index, which the schema tool drops only for a declared constraint on that column alone; declare one (on the entity or a mapped superclass, by `columns` or by `fields` naming the property), or map the association as `#[ManyToOne]` under one. `mappedBy` sides, `#[Id]` associations and composite join columns are exempt |
| `RequiredForeignKeyIndexRule` | Requires the join column(s) of every owning `#[ManyToOne]`/`#[OneToOne]` of an `#[Entity]` to lead a declared `#[Index]` or `#[UniqueConstraint]` (by `columns`, or by `fields` naming the property) on the entity or a parent, unless the association is the first `#[Id]`; forbids `#[JoinColumn(unique: true)]` in favour of a named `#[UniqueConstraint]` — Doctrine otherwise adds a hash-based `IDX_`/`UNIQ_` index on the join column. Unnamed join columns default to `<property>_id`; column names are compared ignoring case, quotes and underscores. Mapped-superclass associations are checked on each entity; join tables are out of reach of the mapping |
| `RequiredForeignKeyNameRule` | Requires a non-empty `foreignKeyName` on one `#[JoinColumn]` of every owning `#[ManyToOne]`/`#[OneToOne]`, and `foreignKeyName` plus `inverseForeignKeyName` on every `#[JoinTable]` (on the attribute or on a nested `new JoinColumn(...)`); an owning association without its `#[JoinColumn]`/`#[JoinTable]` is flagged too, `mappedBy` sides are ignored — Doctrine otherwise autogenerates a hash-based `FK_` name with the same drawbacks |
| `RequiredIndexNameRule` | Requires a non-empty `name` on `#[Index]` and `#[UniqueConstraint]` (named argument or positional string) — Doctrine otherwise autogenerates a hash-based `IDX_`/`UNIQ_` name that changes with the table or columns, breaks schema diffs and cannot be referenced from code |

### Secrets

| Rule | What it enforces |
|------|-----------------|
| `SensitiveParameterForwardingRule` | Requires `#[\SensitiveParameter]` on a parameter passed as is into a `#[\SensitiveParameter]` parameter — PHP redacts trace arguments per frame, so an unmarked caller leaks the value. Only a parameter variable passed directly is followed; closure parameters are skipped. Built-in callees are matched against what PHP core marks (e.g. `password_hash($password)`, `hash_hmac($key)`, `PDO::__construct($password)`), including inherited methods and user subclasses |
| `SensitiveParameterInheritanceRule` | Requires a method to keep `#[\SensitiveParameter]` on every parameter its parent class or an interface marks, matched by position — PHP does not inherit the attribute. Constructors are compared with interfaces only; private parent methods are skipped |

### Test discipline

| Rule | What it enforces |
|------|-----------------|
| `NoTestImportRule` | Forbids production code (outside a `Tests` namespace segment) from `use`-importing test code (a name with a `Tests` segment, the namespace `tests/` maps to) |
| `NoInheritedAssertCallRule` | Requires `PHPUnit\Framework\Assert::assertX()` — forbids calling assertions inherited from `Assert` via `$this->`, `self::`, `static::`, or `parent::`; assert-prefixed helpers declared elsewhere are unaffected |
| `RequiredTestDoxRule` | Requires `#[TestDox]` with a non-empty sentence on every test method of a `TestCase` subclass (`test`-prefixed or `#[Test]`-marked, abstract bases included); a class-level `#[TestDox]` does not count, and nothing about the wording is enforced |

### Architecture boundaries (not auto-registered — wire with your own matrix)

| Rule | What it enforces |
|------|-----------------|
| `ModuleBoundaryRule` | A module dependency graph within a modular monolith: a module (first namespace segment under the configured root) may import another governed module only along an explicitly allowed edge |
| `VendorBoundaryRule` | Which vendor namespaces each module may import: prefixes match whole segments, dev namespaces (default segment `Tests`) additionally get the dev allowlists, known debt is exempted per FQCN |

### DI discipline

| Rule | What it enforces |
|------|-----------------|
| `NoSuperglobalRule` | Forbids `$_GET`, `$_POST`, `$_SERVER`, `$_ENV`, `$_REQUEST`, `$_FILES`, `$_COOKIE`, `$_SESSION`, `$GLOBALS` |

## Building block rules

These are parameterized rules not auto-registered — they are used to compose higher-level rules or can be registered directly as services in your project's `phpstan.neon`:

| Rule | What it enforces |
|------|-----------------|
| `FinalClassRule` | Class must be `final` |
| `ReadonlyClassRule` | Class must be `readonly` |
| `PrivatePropertyRule` | All properties must be `private` |
| `ProtectedPropertyRule` | No `public` properties allowed |
| `ForbiddenSuffixRule` | Class name must not end with specific suffixes (compared case-insensitively, so `CreateUserHANDLER` is reported for `Handler`) |
| `RequiredAttributeRule` | Concrete class must declare a specific attribute (matched by canonical class name via PHPStan reflection, so a miscased reference to the attribute satisfies it) |
| `AttributeTargetRule` | A class carrying a specific attribute (or any attribute extending/implementing it) must implement a given interface; abstract classes, interfaces and traits carrying it are always reported, since attributes are not inherited. Register one instance per attribute |
| `InterfaceConstraintRule` | Applies a rule only to classes implementing a specific interface |
| `CompositeRule` | Combines multiple rules into one |

## Configuration example

```neon
services:
    -
        class: Bluenostrum\PhpStan\Rule\FinalClassRule
        arguments:
            identifier: 'app.finalClass'
        tags:
            - phpstan.rules.rule
```
