<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\AttributeTarget;

#[Authenticated]
#[Anonymous]
final class DoublyAnnotatedService
{
}
