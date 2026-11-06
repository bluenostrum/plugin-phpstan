<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

final class ImplicitNowSubclass
{
    public function make(): Stamp
    {
        return new Stamp();
    }
}
