<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

use bluenostrum\Core\Uuid\UuidFactory;

final class UuidValidUsage
{
    public function __construct(
        private UuidFactory $uuidFactory,
    ) {
    }

    public function generate(): string
    {
        return $this->uuidFactory->generate()->toString();
    }
}
