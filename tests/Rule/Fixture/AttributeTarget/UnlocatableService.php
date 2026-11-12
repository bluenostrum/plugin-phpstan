<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\AttributeTarget;

// Named apart from its file, so the reflection provider of the test cannot locate it.
#[Authenticated]
final class ServiceOutsideItsFile
{
}
