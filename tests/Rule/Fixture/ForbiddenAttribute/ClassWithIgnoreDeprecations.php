<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenAttribute;

use PHPUnit\Framework\Attributes\IgnoreDeprecations;

#[IgnoreDeprecations]
final class ClassWithIgnoreDeprecations
{
}
