<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Assert;

use Webmozart\Assert\Assert;

use function assert;
use function is_int;
use function is_numeric;
use function is_string;
use function var_dump;

// (a) POSITIVE: inside a matched class, assert(is_numeric($x)) where $x is mixed — flagged
class FooRepository
{
    public function findCount(): int
    {
        /** @var mixed $result */
        $result = null;
        assert(is_numeric($result)); // error on this line

        return (int) $result;
    }

    // (b) NEGATIVE: Webmozart Assert::numeric in a matched class — NOT flagged
    public function findCountSafe(): int
    {
        /** @var mixed $result */
        $result = null;
        Assert::numeric($result); // no error

        return (int) $result;
    }

    // (c) NEGATIVE: assert(is_string($x)) where $x is string, not mixed — NOT flagged
    public function findName(): string
    {
        $name = 'hello';
        assert(is_string($name)); // no error — $name is string, not mixed

        return $name;
    }
}

// (d) POSITIVE: second matched class, assert(is_int($x)) where $x is mixed — flagged
class BarRepository
{
    public function findId(): int
    {
        /** @var mixed $value */
        $value = null;
        assert(is_int($value)); // error on this line

        return (int) $value;
    }
}

// (e) NEGATIVE: non-assert call wrapping a target function on mixed — NOT flagged
// Kills the ReturnRemoval mutant on the `!== 'assert'` guard.
class WrappedCallRepository
{
    public function processResult(): bool
    {
        /** @var mixed $result */
        $result = null;
        var_dump(is_numeric($result)); // no error — outer call is var_dump, not assert

        return true;
    }
}

// (f) NEGATIVE: assert(is_string($x)) in a class outside the configured patterns — NOT flagged
class SomeService
{
    public function process(): string
    {
        /** @var mixed $data */
        $data = null;
        assert(is_string($data)); // no error — class not matched by patterns

        return (string) $data;
    }
}

// (g) NEGATIVE: assert() without arguments in a matched class — NOT flagged, and no warning reading the missing argument
class NoArgumentRepository
{
    public function check(): void
    {
        assert(); // no error
    }
}

const IS_NUMERIC = true;

// (h) NEGATIVE: assert() on a constant named like a target function, in a matched class — NOT flagged
// Kills the ReturnRemoval mutant on the `instanceof FuncCall` guard: a constant
// fetch has a name but no arguments to check.
class ConstantRepository
{
    public function check(): void
    {
        assert(IS_NUMERIC); // no error
    }
}

// (i) NEGATIVE: calls the rule cannot read or does not target, in a matched class — NOT flagged
class UnreadCallRepository
{
    public function check(callable $callback): void
    {
        /** @var mixed $result */
        $result = null;
        $callback(is_numeric($result)); // no error — dynamic outer call
        assert($callback($result)); // no error — dynamic inner call
        assert(is_bool($result)); // no error — not a target function
        assert(is_string()); // no error — nothing to check
    }
}

// (j) NEGATIVE: assert(is_numeric($x)) on a mixed value outside any class — NOT flagged
function checkOutsideClass(): void
{
    /** @var mixed $result */
    $result = null;
    assert(is_numeric($result)); // no error — no class to match
}
