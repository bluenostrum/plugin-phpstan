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
