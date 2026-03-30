<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

use bluenostrum\Core\Cqrs\Message;

final readonly class ForbiddenSuffixCommand implements Message
{
    private string $content;
}