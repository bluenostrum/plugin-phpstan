<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

use bluenostrum\Core\EventSourcing\DeletionAwareAggregate;

final class DeletionManualCall
{
    public function delete(DeletionAwareAggregate $aggregate): void
    {
        $aggregate->recordEntityDeleted();
    }
}
