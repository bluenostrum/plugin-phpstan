<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\AttributeTarget;

#[Authenticated]
#[Anonymous]
final class DoublyAnnotatedService
{
}
