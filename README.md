# bluenostrum/phpstan-rules

Custom PHPStan rules for enforcing bluenostrum architectural patterns: CQRS message immutability, handler structure, clock/UUID abstraction, transaction boundaries, and more.

## Installation

```bash
composer require --dev bluenostrum/phpstan-rules
```

The extension is auto-registered via PHPStan's `composer.json` `extra.phpstan.includes`.

## Rules included automatically

These rules are registered by `extension.neon` and apply to any project using this package:

| Rule | What it enforces |
|------|-----------------|
| `DateTimeImmutableOnlyRule` | Forbids `DateTime` and `DateTimeInterface` — only `DateTimeImmutable` allowed |
| `MessageRule` | Commands/queries must be `final readonly` with private properties and no forbidden suffixes |
| `EventRule` | Events must be `final readonly` with private properties |
| `HandlerRule` | Handlers must be `final readonly` with private properties and no `Handler` suffix |
| `EventHandlerRule` | Event handlers must be `final readonly` with private properties |
| `ResultRule` | Result classes must be `final readonly` with private properties |
| `ExceptionRule` | Exceptions must be `final` with protected properties |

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
