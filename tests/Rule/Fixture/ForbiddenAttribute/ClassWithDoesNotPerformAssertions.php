<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenAttribute;

use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;

final class ClassWithDoesNotPerformAssertions
{
    #[DoesNotPerformAssertions]
    public function someMethod(): void
    {
    }
}
