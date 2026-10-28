# AGENTS.md

This file provides guidance to AI coding agents when working with code in this repository.

## Overview

This is a PHPStan extension package (`bluenostrum/plugin-phpstan`) providing custom static analysis rules that enforce bluenostrum architectural patterns. It has no runtime dependency on any other bluenostrum package: interface-constrained rules are generic building blocks that consumers wire to their own interfaces (by FQCN) in their `phpstan.neon`, so the rules stay decoupled from the framework.

## Common Development Commands

- **Run All Checks**: `composer dev:test`
- **Unit Tests**: `composer dev:phpunit`
- **Static Analysis**: `composer dev:phpstan` and `composer dev:psalm`
- **Code Style Check**: `composer dev:phpcs`
- **Auto-fix Code**: `composer dev:fix`
- **Linting**: `composer dev:lint`

## Architecture

### Directory Structure

- `src/` — Rule classes under `Bluenostrum\PhpStan\Rule` namespace
- `tests/` — PHPStan `RuleTestCase` tests under `Bluenostrum\PhpStan\Tests\Rule`
- `data/` — Test fixture PHP files used by rule tests (not autoloaded in production)
- `extension.neon` — Auto-registered rules: the global rules plus the `ForbiddenAttributeRule` services (forbidden PHPUnit attributes), and `includes` for the upstream PHPStan extensions (deprecation, doctrine, phpunit, strict, symfony, webmozart-assert)

### Rule Categories

1. **Building blocks** — Generic, parameterized rules that are **not** auto-registered. Consumers (or composed configs) wire them in their own `phpstan.neon`, supplying an `identifier` and any other parameters:
   - `FinalClassRule(identifier)` — requires matched classes to be `final`
   - `ReadonlyClassRule(identifier)` — requires matched classes to be `readonly`
   - `PrivatePropertyRule(identifier)` — requires properties to be `private`
   - `ProtectedPropertyRule(identifier)` — requires properties to be `protected`
   - `ForbiddenSuffixRule(forbiddenSuffixes, identifier)` — bans the given class-name suffixes, compared case-insensitively (suffixes are lowered once at construction)
   - `ForbiddenAttributeRule(attributeClass, identifier, message)` — bans a specific attribute (also used auto-registered — see category 3)
   - `RequiredAttributeRule(attributeClass, identifier, message, excludePatterns)` — requires concrete classes to declare a specific attribute (interfaces, traits, abstract classes and excluded namespaces are exempt); attribute references are resolved to canonical class names through PHPStan reflection, so miscased references match; compose with `InterfaceConstraintRule` to scope it to an interface's implementors
   - `AttributeTargetRule(attributeClass, requiredInterface)` — the inverse of `InterfaceConstraintRule`: selects classes by attribute and requires every class carrying `attributeClass` (or an attribute extending/implementing it, so one parent type covers a family) to implement `requiredInterface`; abstract classes, interfaces and traits carrying it are always reported, since attributes are not inherited. Fixed identifier `bluenostrum.attribute.target`; one instance per attribute. Visits `Stmt\ClassLike` (PHPStan emits no `InClassNode` for trait declarations) and resolves the class and its attributes through the injected `ReflectionProvider`, so miscased references match; anonymous classes are skipped
   - `CompositeRule(rules)` — runs several class rules as one
   - `InterfaceConstraintRule(innerRule, requiredInterface)` — applies `innerRule` only to classes implementing `requiredInterface`. This is the composition primitive: bind a generic building block to your own framework interface here rather than shipping a framework-coupled rule, which keeps this package free of any runtime bluenostrum/framework dependency.
   - `ModuleBoundaryRule(rootNamespace, allowedDependencies, exemptImports)` — enforces a module dependency graph within a modular monolith (module = first segment under the root namespace); consumers wire it with their own matrix, and may register several instances at different roots (e.g. one for the package root and one scoped to a sub-tree)
   - `VendorBoundaryRule(rootNamespace, allowedVendors, alwaysAllowed, alwaysAllowedInDev, allowedDevVendors, exemptImports, devSegment)` — enforces which vendor namespaces each module may import; namespaces containing the dev segment (default `Tests`) additionally get the dev allowlists, so test-only vendors never become available to production code
   - `ModuleResolver(rootNamespace)` — helper (not a `Rule`) resolving fully-qualified names relative to a root namespace (root membership, owning module, segments below the root); consumed by `ModuleBoundaryRule` and `VendorBoundaryRule`
   - `NamespacePatternMatcher(patterns, excludePatterns)` — helper (not a `Rule`) for namespace include/exclude matching; currently standalone, not consumed by any shipped rule.
2. **Auto-registered global rules** — Registered in `extension.neon` `rules:`, applied to all code with no configuration. The full set (60 rules):
   - *Type & language safety*: `DateTimeImmutableOnlyRule` (`DateTimeImmutable` over `DateTime`/`DateTimeInterface`), `DeclareStrictTypesRule` (`declare(strict_types=1)` in every file), `EnumBackedTypeRule` (enums must be `string`/`int`-backed), `NoCastFunctionRule` (no `intval`/`strval`/… — use explicit casts), `NoCastToArrayRule` (no `(array)`), `NoCastToObjectRule` (no `(object)`), `NoNonCanonicalCastRule` (use canonical cast spelling), `NoIsNullRule` (use `=== null`), `NoIssetRule` (use explicit null comparisons), `NoEmptyRule` (use explicit comparisons), `RequiredDollarEndOnlyRule` (constant regexes ending in an unescaped `$` need the `D` modifier, or `$` also matches before a trailing newline; checks `preg_match`/`preg_match_all`/`preg_grep`, Webmozart `Assert::regex` and its `nullOr`/`all` variants including subclasses, and `PATTERN`/`*_PATTERN` class constants; a call site passing such a constant is left to its declaration; the `m` modifier exempts, since `D` is ignored there)
   - *Control flow*: `NoSwitchRule` (use `match`), `NoElseRule` / `NoElseIfRule` (use early returns), `NoGotoRule`
   - *Forbidden constructs & functions*: `NoCompactRule`, `NoExtractRule`, `NoEvalRule`, `NoUnserializeRule` (use `json_decode`), `NoCallUserFuncRule` (use first-class callables), `NoFuncGetArgsRule` (use variadics), `NoArrayPushRule` (use `$a[] =`), `NoStringInterpolationRule` (use `sprintf`), `NoLegacyRandRule` (use `random_int`/`random_bytes`), `NoSleepRule`, `NoMagicMethodRule` (`__get`/`__set`/`__call`/…), `NoGlobalKeywordRule` (inject dependencies), `NoStaticPropertyRule`, `NoSuperglobalRule` (`$_GET`/`$_POST`/…), `NoSetAccessibleRule` (no-op since PHP 8.1)
   - *Output & debug*: `NoEchoRule`, `NoPrintRule`, `NoDebugStatementRule` (`var_dump`/`print_r`/`dd`/`dump`), `NoDieRule` (`die`/`exit` — throw instead)
   - *Error handling*: `NoEmptyCatchRule`, `NoErrorSuppressionRule` (`@`), `NoTriggerErrorRule` (throw instead)
   - *Deprecated / legacy APIs*: `NoMysqliExecuteRule` (use `mysqli_stmt_execute`), `NoSocketSetTimeoutRule` (use `stream_set_timeout`), `NoParseUrlRule` (use `Uri\Rfc3986Uri`), `NoHttpResponseHeaderRule` (use an HTTP client), `NoUtf8EncodeDecodeRule` (use `mb_convert_encoding`), `NoNoopResourceCloseRule`
   - *Shell / IO*: `NoShellExecutionRule` (backticks, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen` — use the Process component)
   - *Naming & shape*: `NoAbstractPrefixRule` (no `Abstract` prefix), `NoInterfaceSuffixRule` (no `Interface` suffix), `NoAnonymousClassRule` (use a named class)
   - *Suppression bans*: `NoPhpcsSuppressionRule`, `NoPsalmSuppressionRule` (`@psalm-suppress`), `NoInfectionSuppressionRule` (`@infection-ignore`)
   - *Doctrine mapping*: `RequiredIndexNameRule` (`#[Index]` and `#[UniqueConstraint]` must declare a non-empty `name`, as the named argument or a positional string; otherwise Doctrine autogenerates a hash-based `IDX_`/`UNIQ_` name that shifts with the table or columns; matched by resolved class name), `RequiredForeignKeyNameRule` (every owning `#[ManyToOne]`/`#[OneToOne]` needs a `#[JoinColumn]` and one of them a non-empty `foreignKeyName`; every `#[JoinTable]` needs `foreignKeyName` and `inverseForeignKeyName`, on the attribute or on a nested `new JoinColumn(...)` of that side; an owning `#[ManyToMany]` needs a `#[JoinTable]`; `mappedBy` sides are inverse and ignored; names are read from named arguments only; otherwise Doctrine autogenerates a hash-based `FK_` name), `RequiredForeignKeyIndexRule` (the join columns of every owning `#[ManyToOne]`/`#[OneToOne]` of an `#[Entity]` must lead a declared `#[Index]`/`#[UniqueConstraint]` on the entity or a parent, by `columns` or by `fields` naming the property, unless the association is the first `#[Id]`; `#[JoinColumn(unique: true)]` is forbidden in favour of a named `#[UniqueConstraint]`; otherwise DBAL adds a hash-based `IDX_`/`UNIQ_` index on the join column. Reads attributes through reflection; unnamed join columns default to `<property>_id`; column names compared ignoring case, quotes and underscores; mapped-superclass associations are checked on each entity and reported on the class; join tables are out of scope since the mapping cannot declare indexes on them), `NoOwningOneToOneRule` (an owning `#[OneToOne]` with a single join column is forbidden unless a declared `#[UniqueConstraint]` on the class or a parent spans exactly that column, by `columns` or by `fields` naming the property: Doctrine forces the column unique and adds a `UNIQ_<hash>` index, which the schema tool drops only in favour of a declared constraint it fulfils; otherwise declare one or map it as `#[ManyToOne]` under one; `mappedBy` sides, `#[Id]` associations and composite join columns are exempt. Property attributes are read from the AST, the class constraints through reflection so constants resolve; unnamed join columns default to `<property>_id`, column names compared ignoring case, quotes and underscores), `NoImplicitIndexRule` (forbids `#[Column(unique: true)]`, which yields a `UNIQ_<hash>`, and the deprecated `#[Table(indexes: …)]`/`#[Table(uniqueConstraints: …)]`, which the index name rules cannot see; named or ORM 3 positional arguments). The two name rules share the `NonBlankName` helper (not a `Rule`), which rejects `null` and blank constant strings and accepts values PHPStan cannot resolve; the AST-based Doctrine rules share `AttributeReader` (not a `Rule`), which groups a node's attributes by resolved class name and looks up named or positional arguments
   - *Secrets*: `SensitiveParameterForwardingRule` (a parameter passed as is into a `#[\SensitiveParameter]` parameter must be marked too, since PHP redacts trace arguments per frame; only a parameter variable passed directly is followed, not a copy, element or derived value, and a closure's own parameters are skipped; PHPStan describes built-in callees without attributes and bans runtime reflection in rules, so their marks come from the generated `BuiltInSensitiveParameters` map (not a `Rule`) of what PHP core marks, e.g. `password_hash($password)`, `hash_hmac($key)`, `PDO::__construct($password)`, looked up by lowercased function or declaring `Class::method` so inherited methods and user subclasses match; unmarked built-ins such as `hash()` pass), `SensitiveParameterInheritanceRule` (a method keeps `#[\SensitiveParameter]` on every parameter its parent class or an interface marks, matched by position, since PHP does not inherit the attribute; constructors are compared with interfaces only, private parent methods are skipped). Both share the `SensitiveParameterMarker` helper (not a `Rule`). `BuiltInSensitiveParameters` is regenerated with `bin/generate-sensitive-parameters` (do not edit it by hand), which downloads php-src at the tag pinned in its `PHP_SRC_TAG` and parses its `*.stub.php` files with `nikic/php-parser`, so the list covers every bundled extension whether or not the local PHP loads it, and merges the marks of signatures behind `#if`/`#else`; PECL extensions (imap, oci8, …) are not covered; bump the tag with the PHP minimum. `BuiltInSensitiveParametersTest` fails when the running PHP marks a parameter the map lacks
   - *Test discipline*: `NoInheritedAssertCallRule` (call assertions as `PHPUnit\Framework\Assert::assertX()`, never via `$this->`/`self::`/`static::`/`parent::`; assert-prefixed helpers declared outside `Assert` are unaffected), `RequiredTestDoxRule` (every test method of a `TestCase` subclass — `test`-prefixed or `#[Test]`-marked, abstract bases included — declares `#[TestDox]` with a non-empty sentence; the class-level attribute does not count and the wording is not enforced)
3. **Auto-registered forbidden-attribute rules** — Registered in `extension.neon` `services:` as four `ForbiddenAttributeRule` instances banning PHPUnit escape hatches in tests: `AllowMockObjectsWithoutExpectations`, `IgnoreDeprecations`, `WithoutErrorHandler`, `DoesNotPerformAssertions`.
4. **Bundled upstream extensions** — `extension.neon` sets `level: max` and `includes:` the upstream PHPStan extensions: `phpstan-deprecation-rules`, `phpstan-doctrine`, `phpstan-phpunit` (extension + rules), `phpstan-strict-rules`, `phpstan-symfony` (extension + rules), and `phpstan-webmozart-assert`.

### Testing

All rules are tested using PHPStan's `RuleTestCase`. Test data fixtures live in `data/` at the repo root. Each test configures the rule with patterns matching `Bluenostrum\PhpStan\Tests\Rule\Data\` and analyses fixture files for expected errors.

## Development Standards

- PHP 8.5.12+ with strict types
- Doctrine Coding Standard compliance
- PHPStan level max, Psalm level 1
- All rule methods must use `#[Override]` attribute
- Pattern parameters must be typed as `list<non-empty-string>`
- All `processNode()` methods must have `@param` and `@return` PHPDoc annotations
