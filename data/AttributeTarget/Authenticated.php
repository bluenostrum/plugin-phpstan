<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\AttributeTarget;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Authenticated implements AccessControl
{
}
