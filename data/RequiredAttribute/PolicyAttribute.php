<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\RequiredAttribute;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PolicyAttribute
{
}
