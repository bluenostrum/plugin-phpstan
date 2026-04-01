<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

final class FinalEntityPublicConstructor
{
    public function __construct(
        private string $name,
    ) {
    }

    public static function create(string $name): self
    {
        return new self($name);
    }
}
