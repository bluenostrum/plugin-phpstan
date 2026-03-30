<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

use bluenostrum\Core\EventSourcing\DeletionAwareAggregate;

final class ExcludedDeletionUsage
{
    public function delete(DeletionAwareAggregate $aggregate): void
    {
        $aggregate->recordEntityDeleted();
    }
}
