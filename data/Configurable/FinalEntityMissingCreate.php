<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

final class FinalEntityMissingCreate
{
    private function __construct(
        private string $name,
    ) {
    }
}
