<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Composed;

use bluenostrum\Core\Event\Event;
use bluenostrum\Core\Event\EventHandler;

/** @implements EventHandler<Event> */
class NonFinalEventHandler implements EventHandler
{
    public function __invoke(Event $event): void
    {
    }
}
