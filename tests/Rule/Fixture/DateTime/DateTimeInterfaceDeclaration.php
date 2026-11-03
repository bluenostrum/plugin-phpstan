<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

interface DateTimeInterfaceDeclaration
{
    public function at(\DateTime $date): \DateTime;
}
