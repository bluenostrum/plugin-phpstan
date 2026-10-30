<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\Sensitive;

interface Labelled
{
    public function __construct(string $label, string $secret);
}
