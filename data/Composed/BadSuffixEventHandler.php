<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Composed;

use bluenostrum\Core\Event\Event;
use bluenostrum\Core\Event\EventHandler;

/** @implements EventHandler<Event> */
final readonly class BadSuffixEventHandler implements EventHandler
{
    public function __invoke(Event $event): void
    {
    }
}
