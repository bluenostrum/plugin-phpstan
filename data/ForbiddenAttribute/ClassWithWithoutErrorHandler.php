<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenAttribute;

use PHPUnit\Framework\Attributes\WithoutErrorHandler;

final class ClassWithWithoutErrorHandler
{
    #[WithoutErrorHandler]
    public function someMethod(): void
    {
    }
}
