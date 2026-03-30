<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

use bluenostrum\Core\Cqrs\Message;

abstract readonly class AbstractMessage implements Message
{
    protected string $content;
}