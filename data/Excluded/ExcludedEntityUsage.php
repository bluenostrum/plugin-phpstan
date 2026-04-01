<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

final class ExcludedEntityUsage
{
    public function __construct(
        private string $name,
    ) {
    }
}
