<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Composed;

use bluenostrum\Core\Cqrs\Handler\Handler;

final readonly class ValidCreateUser implements Handler
{
    public function handle(object $message): void
    {
    }
}
