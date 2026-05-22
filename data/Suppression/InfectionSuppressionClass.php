<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\Suppression;

final class InfectionSuppressionClass
{
    private string $value;

    /** @infection-ignore-all */
    public function doSomething(): void
    {
    }
}
