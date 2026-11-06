<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class GetDefinedVarsClass
{
    /** @return array<string, mixed> */
    public function run(): array
    {
        return get_defined_vars();
    }
}
