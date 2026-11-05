<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class MiscasedAndDynamicCallClass
{
    public function miscased(mixed $value): bool
    {
        return IS_NULL($value);
    }

    public function dynamic(mixed $value): bool
    {
        $function = 'is_null';

        return $function($value);
    }
}
