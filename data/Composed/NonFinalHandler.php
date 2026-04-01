<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Composed;

use bluenostrum\Core\Cqrs\Handler\Handler;

class NonFinalHandler implements Handler
{
    private string $content;

    public function handle(object $message): void
    {
    }
}