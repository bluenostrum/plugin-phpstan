<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

final class InheritedDateTimeInterfaceUsage extends DateTimeInterfaceParent
{
    public function ownMethod(): string
    {
        return 'no datetime here';
    }
}
