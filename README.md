# bluenostrum/phpstan-rules

Custom PHPStan rules for enforcing bluenostrum architectural patterns: CQRS message immutability, handler structure, clock/UUID abstraction, transaction boundaries, and more.

## Installation

```bash
composer require --dev bluenostrum/phpstan-rules
```

The extension is auto-registered via PHPStan's `composer.json` `extra.phpstan.includes`.

## Rules included automatically

These rules are registered by `extension.neon` and apply to any project using this package.

### Architectural rules (CQRS / DDD)

| Rule | What it enforces |
|------|-----------------|
| `DateTimeImmutableOnlyRule` | Forbids `DateTime` and `DateTimeInterface` — only `DateTimeImmutable` allowed |
| `MessageRule` | Commands/queries must be `final readonly` with private properties and no forbidden suffixes |
| `EventRule` | Events must be `final readonly` with private properties |
| `HandlerRule` | Handlers must be `final readonly` with private properties and no `Handler` suffix |
| `EventHandlerRule` | Event handlers must be `final readonly` with private properties |
| `ResultRule` | Result classes must be `final readonly` with private properties |
| `ExceptionRule` | Exceptions must be `final` with protected properties |

### Forbidden constructs

| Rule | What it enforces |
|------|-----------------|
| `NoShellExecutionRule` | Forbids shell execution: backticks, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen` |
| `NoCompactRule` | Forbids `compact()` — use explicit arrays instead |
| `NoDebugStatementRule` | Forbids `var_dump`, `print_r`, `dd`, `dump`, `debug_backtrace`, etc. |
| `NoDieRule` | Forbids `die()` and `exit()` — throw exceptions instead |
| `NoEmptyCatchRule` | Forbids empty catch blocks — handle, log, or re-throw |
| `NoErrorSuppressionRule` | Forbids the `@` error suppression operator |
| `NoEvalRule` | Forbids `eval()` |
| `NoExtractRule` | Forbids `extract()` — use explicit variable assignments |
| `NoGotoRule` | Forbids `goto` |
| `NoSwitchRule` | Forbids `switch` statements — use `match` expressions instead |

### Type safety

| Rule | What it enforces |
|------|-----------------|
| `DeclareStrictTypesRule` | Requires `declare(strict_types=1)` in every file |
| `EnumBackedTypeRule` | Requires all enums to be backed by `string` or `int` |
| `NoMagicMethodRule` | Forbids `__get`, `__set`, `__call`, `__callStatic`, `__isset`, `__unset` |

### Cross-tool enforcement

| Rule | What it enforces |
|------|-----------------|
| `NoPhpcsSuppressionRule` | Forbids `phpcs:ignore`, `phpcs:disable`, `@phpcsSuppress` |
| `NoPsalmSuppressionRule` | Forbids `@psalm-suppress` annotations |

### DI discipline

| Rule | What it enforces |
|------|-----------------|
| `NoSuperglobalRule` | Forbids `$_GET`, `$_POST`, `$_SERVER`, `$_ENV`, `$_REQUEST`, `$_FILES`, `$_COOKIE`, `$_SESSION`, `$GLOBALS` |

## Rules requiring configuration

These rules are not auto-registered because they require project-specific namespace patterns. Register them as services in your project's `phpstan.neon`:

| Rule | What it enforces |
|------|-----------------|
| `ClockUsageRule` | Forbids `new DateTime()`, `Carbon::now()`, etc. — enforces Clock DI |
| `UuidFactoryUsageRule` | Forbids `Uuid::uuid*()` — enforces UuidFactory DI |
| `TransactionBoundaryRule` | Forbids `flush()`, `beginTransaction()`, `commit()`, `rollback()` |
| `DeletionEventRecordingRule` | Forbids manual `recordEntityDeleted()` calls |
| `MessageHandlerMappingRule` | Ensures each message class has a corresponding handler file |
| `ReservedKeywordsRule` | Forbids specific keywords in class names |
| `InterfaceImplementationRule` | Enforces interface implementation by namespace pattern |
| `NoPublicPropertyRule` | Forbids public properties in matched namespaces |
| `InterfaceConstraintRule` | Applies a rule only to classes implementing a specific interface |
| `CompositeRule` | Combines multiple rules into one |

### Building block rules

These are low-level rules used by the composed rules above, but can also be used directly:

| Rule | What it enforces |
|------|-----------------|
| `FinalClassRule` | Class must be `final` |
| `ReadonlyClassRule` | Class must be `readonly` |
| `PrivatePropertyRule` | All properties must be `private` |
| `ProtectedPropertyRule` | No `public` properties allowed |
| `ForbiddenSuffixRule` | Class name must not end with specific suffixes |

## Configuration example

```neon
services:
    -
        class: bluenostrum\PhpStan\Rule\ClockUsageRule
        arguments:
            patterns:
                - '/^App\\Service\\/'
                - '/^App\\Handler\\/'
            excludePatterns:
                - '/^App\\Fixtures\\/'
        tags:
            - phpstan.rules.rule
```
