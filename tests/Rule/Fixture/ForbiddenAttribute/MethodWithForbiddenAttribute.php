<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenAttribute;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;

final class MethodWithForbiddenAttribute
{
    #[AllowMockObjectsWithoutExpectations]
    public function someMethod(): void
    {
    }
}
