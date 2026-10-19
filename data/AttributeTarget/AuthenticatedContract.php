<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\AttributeTarget;

#[Authenticated]
interface AuthenticatedContract extends Message
{
}
