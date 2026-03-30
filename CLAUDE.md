# CLAUDE.md

This file provides guidance to Claude Code when working with code in this repository.

## Overview

This is a PHPStan extension package (`bluenostrum/phpstan-rules`) providing custom static analysis rules that enforce bluenostrum architectural patterns. It depends on `bluenostrum/core` for type references used in composed rules.

## Common Development Commands

- **Run All Checks**: `composer dev:test`
- **Unit Tests**: `composer dev:phpunit`
- **Static Analysis**: `composer dev:phpstan` and `composer dev:psalm`
- **Code Style Check**: `composer dev:phpcs`
- **Auto-fix Code**: `composer dev:fix`
- **Linting**: `composer dev:lint`

## Architecture

### Directory Structure

- `src/` — Rule classes under `bluenostrum\PhpStan\Rule` namespace
- `tests/` — PHPStan `RuleTestCase` tests under `bluenostrum\PhpStan\Tests\Rule`
- `data/` — Test fixture PHP files used by rule tests (not autoloaded in production)
- `extension.neon` — Auto-registered rules (composed rules that enforce core's architecture)

### Rule Categories

1. **Building blocks** — Generic, parameterized rules (`FinalClassRule`, `ReadonlyClassRule`, `PrivatePropertyRule`, `ProtectedPropertyRule`, `ForbiddenSuffixRule`, `CompositeRule`, `InterfaceConstraintRule`)
2. **Composed rules** — Combine building blocks with core interfaces (`MessageRule`, `EventRule`, `HandlerRule`, `EventHandlerRule`, `ResultRule`, `ExceptionRule`). These are registered in `extension.neon`.
3. **Configurable rules** — Accept namespace patterns via constructor (`ClockUsageRule`, `UuidFactoryUsageRule`, `TransactionBoundaryRule`, `DeletionEventRecordingRule`, `MessageHandlerMappingRule`, `ReservedKeywordsRule`, `InterfaceImplementationRule`). Consumers configure these in their own `phpstan.neon`.

### Testing

All rules are tested using PHPStan's `RuleTestCase`. Test data fixtures live in `data/` at the repo root. Each test configures the rule with patterns matching `bluenostrum\PhpStan\Tests\Rule\Data\` and analyses fixture files for expected errors.

## Development Standards

- PHP 8.5+ with strict types
- Doctrine Coding Standard compliance
- PHPStan level max, Psalm level 1
- All rule methods must use `#[Override]` attribute
- Pattern parameters must be typed as `list<non-empty-string>`
- All `processNode()` methods must have `@param` and `@return` PHPDoc annotations
