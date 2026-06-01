# CLAUDE.md

This file provides guidance to Claude Code when working with code in this repository.

## Overview

This is a PHPStan extension package (`bluenostrum/phpstan-rules`) providing custom static analysis rules that enforce bluenostrum architectural patterns. It depends on `bluenostrum/bluenostrum` for type references used in composed rules.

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
- `extension.neon` — Auto-registered rules (composed rules that enforce core's architecture)

### Rule Categories

1. **Building blocks** — Generic, parameterized rules (`FinalClassRule`, `ReadonlyClassRule`, `PrivatePropertyRule`, `ProtectedPropertyRule`, `ForbiddenSuffixRule`, `CompositeRule`, `InterfaceConstraintRule`)
2. **Composed rules** — Combine building blocks with core interfaces (`MessageRule`, `EventRule`, `HandlerRule`, `EventHandlerRule`, `ResultRule`, `ExceptionRule`). These are registered in `extension.neon`.
3. **Global rules** — Apply to all code unconditionally, registered in `extension.neon`:
   - `DateTimeImmutableOnlyRule` — Enforces `DateTimeImmutable` over `DateTime`/`DateTimeInterface`
   - `DeclareStrictTypesRule` — Requires `declare(strict_types=1)` in every file
   - `EnumBackedTypeRule` — Requires enums to be backed by `string` or `int`
   - `NoShellExecutionRule` — Forbids shell execution: backticks, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen`
   - `NoCompactRule` — Forbids `compact()`
   - `NoDebugStatementRule` — Forbids `var_dump`, `print_r`, `dd`, `dump`, etc.
   - `NoDieRule` — Forbids `die()` and `exit()`
   - `NoEmptyCatchRule` — Forbids empty catch blocks
   - `NoErrorSuppressionRule` — Forbids the `@` error suppression operator
   - `NoEvalRule` — Forbids `eval()`
   - `NoExtractRule` — Forbids `extract()`
   - `NoGotoRule` — Forbids `goto`
   - `NoMagicMethodRule` — Forbids `__get`, `__set`, `__call`, `__callStatic`, `__isset`, `__unset`
   - `NoPhpcsSuppressionRule` — Forbids `phpcs:ignore`, `phpcs:disable`, `@phpcsSuppress`
   - `NoPsalmSuppressionRule` — Forbids `@psalm-suppress`
   - `NoSuperglobalRule` — Forbids `$_GET`, `$_POST`, `$_SERVER`, `$_ENV`, etc.
   - `NoSwitchRule` — Forbids `switch` statements (use `match` instead)
4. **Configurable rules** — Accept namespace patterns via constructor. Consumers configure these in their own `phpstan.neon`:
   - `ClockUsageRule`, `UuidFactoryUsageRule`, `TransactionBoundaryRule`, `DeletionEventRecordingRule`, `MessageHandlerMappingRule`, `ReservedKeywordsRule`, `InterfaceImplementationRule`
   - `NoPublicPropertyRule` — Forbids public properties in matched namespaces

### Testing

All rules are tested using PHPStan's `RuleTestCase`. Test data fixtures live in `data/` at the repo root. Each test configures the rule with patterns matching `Bluenostrum\PhpStan\Tests\Rule\Data\` and analyses fixture files for expected errors.

## Development Standards

- PHP 8.5+ with strict types
- Doctrine Coding Standard compliance
- PHPStan level max, Psalm level 1
- All rule methods must use `#[Override]` attribute
- Pattern parameters must be typed as `list<non-empty-string>`
- All `processNode()` methods must have `@param` and `@return` PHPDoc annotations
