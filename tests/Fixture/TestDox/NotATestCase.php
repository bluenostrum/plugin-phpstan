<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\TestDox;

use PHPUnit\Framework\Attributes\Test;

// Outside the TestCase hierarchy the naming and the attribute mean nothing.
final class NotATestCase
{
    public function testLooksLikeATest(): bool
    {
        return true;
    }

    #[Test]
    public function markedButNotATest(): bool
    {
        return true;
    }
}
