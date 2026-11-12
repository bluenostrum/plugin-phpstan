<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Assert;

use Exception;
use RuntimeException;
use Webmozart\Assert\Assert;

use function assert;

// (a) POSITIVE: parent type narrowed to child type — flagged
function testInstanceofNarrowing_parentToChild(Exception $e): void
{
    assert($e instanceof RuntimeException); // error on this line
}

// (b) NEGATIVE: nullable narrowed to non-null same class — NOT flagged
function testInstanceofNarrowing_nullableToNonNull(RuntimeException|null $e): void
{
    assert($e instanceof RuntimeException); // no error
}

// (c) NEGATIVE: Webmozart Assert::isInstanceOf — NOT flagged
function testInstanceofNarrowing_webmozart(Exception $e): void
{
    Assert::isInstanceOf($e, RuntimeException::class); // no error
}

// (d) NEGATIVE: already exactly the target type — NOT flagged
function testInstanceofNarrowing_exactType(RuntimeException $e): void
{
    assert($e instanceof RuntimeException); // no error
}

// (e) NEGATIVE: assert() without arguments — NOT flagged, and no warning reading the missing argument
function testInstanceofNarrowing_noArguments(): void
{
    assert(); // no error
}

final class InstanceofNarrowingFlags
{
    public const bool ENABLED = true;
}

// (f) NEGATIVE: assert() on an expression naming a class that is not instanceof — NOT flagged
// Kills the ReturnRemoval mutant on the `instanceof Instanceof_` guard: a class
// constant fetch has a class name but no expression to narrow.
function testInstanceofNarrowing_classConstant(): void
{
    assert(InstanceofNarrowingFlags::ENABLED); // no error
}

function testInstanceofNarrowing_object(object $subject): void
{
    assert($subject instanceof RuntimeException);
}

function testInstanceofNarrowing_mixed(mixed $subject): void
{
    assert($subject instanceof RuntimeException);
}

function testInstanceofNarrowing_nullableObject(object|null $subject): void
{
    assert($subject instanceof RuntimeException);
}

function testInstanceofNarrowing_scalar(int $subject): void
{
    assert($subject instanceof RuntimeException);
}

function testInstanceofNarrowing_unknownClass(mixed $subject): void
{
    assert($subject instanceof UnknownNarrowingTarget);
}

function testInstanceofNarrowing_nullableParent(Exception|null $subject): void
{
    assert($subject instanceof RuntimeException);
}

function testInstanceofNarrowing_classOrFalse(RuntimeException|false $subject): void
{
    assert($subject instanceof RuntimeException);
}

function testInstanceofNarrowing_objectOrScalar(object|int $subject): void
{
    assert($subject instanceof RuntimeException);
}

function testInstanceofNarrowing_unknownTarget(Exception $subject): void
{
    assert($subject instanceof UnknownNarrowingTarget);
}

function testInstanceofNarrowing_unknownDeclaredClass(UnknownNarrowingSubject $subject): void
{
    assert($subject instanceof RuntimeException);
}

function testInstanceofNarrowing_dynamicClass(Exception $subject, string $class): void
{
    assert($subject instanceof $class);
}

function testInstanceofNarrowing_dynamicCall(callable $check, Exception $subject): void
{
    $check($subject instanceof RuntimeException);
}

function testInstanceofNarrowing_otherFunction(Exception $subject): bool
{
    return boolval($subject instanceof RuntimeException);
}
