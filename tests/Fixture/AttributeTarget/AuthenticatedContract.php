<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\AttributeTarget;

#[Authenticated]
interface AuthenticatedContract extends Message
{
}
