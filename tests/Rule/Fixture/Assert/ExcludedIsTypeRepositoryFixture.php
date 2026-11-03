<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Assert;

use function assert;
use function is_numeric;

// Matched by the check patterns but skipped via excludePatterns — NOT flagged.
class ExcludedRepository
{
    public function findCount(): int
    {
        /** @var mixed $result */
        $result = null;
        assert(is_numeric($result)); // no error — excluded by excludePatterns

        return (int) $result;
    }
}
