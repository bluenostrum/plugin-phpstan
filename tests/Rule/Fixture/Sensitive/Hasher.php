<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use SensitiveParameter;

interface Hasher
{
    public function hash(string $algorithm, #[SensitiveParameter] string $plain): string;
}
