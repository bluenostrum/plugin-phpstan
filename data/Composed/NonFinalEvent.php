<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Composed;

use bluenostrum\Core\Event\Event;

class NonFinalEvent implements Event
{
    private string $content;
}