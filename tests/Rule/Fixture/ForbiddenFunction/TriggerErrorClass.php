<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class TriggerErrorClass
{
    public function run(): void
    {
        trigger_error('something went wrong', E_USER_ERROR);
    }
}
