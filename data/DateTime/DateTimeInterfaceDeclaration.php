<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\DateTime;

interface DateTimeInterfaceDeclaration
{
    public function at(\DateTime $date): \DateTime;
}
