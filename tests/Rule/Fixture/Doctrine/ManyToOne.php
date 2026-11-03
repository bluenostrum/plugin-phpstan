<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Attribute;

// A homonym of Doctrine's attribute: must not be matched.
#[Attribute(Attribute::TARGET_PROPERTY)]
final class ManyToOne
{
}
