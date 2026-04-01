<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Composed;

use bluenostrum\Core\Cqrs\Event;
use bluenostrum\Core\Cqrs\Handler\EventHandler;

/** @implements EventHandler<Event> */
class NonFinalEventHandler implements EventHandler
{
    public function __invoke(Event $event): void
    {
    }
}
