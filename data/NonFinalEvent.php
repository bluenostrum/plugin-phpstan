<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

use bluenostrum\Core\Cqrs\Event;

class NonFinalEvent implements Event
{
    private string $content;
}