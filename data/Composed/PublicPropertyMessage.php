<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Composed;

use bluenostrum\Core\Cqrs\Message;

final readonly class PublicPropertyMessage implements Message
{
    public string $content;
}