<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

use bluenostrum\Core\Cqrs\Message;

readonly class NonFinalMessage implements Message
{
    private string $content;
}