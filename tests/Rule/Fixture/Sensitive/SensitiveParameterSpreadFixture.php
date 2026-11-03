<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use SensitiveParameter;

final class SensitiveParameterSpreadFixture
{
    /** @param list<string> $secrets */
    public function spreadsIntoSeveralUnmarked(KeyRing $keyRing, #[SensitiveParameter] array $secrets): bool
    {
        return $keyRing->verify(...$secrets);
    }
}
