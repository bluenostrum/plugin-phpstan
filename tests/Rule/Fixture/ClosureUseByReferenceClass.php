<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture;

final class ClosureUseByReferenceClass
{
    public function run(): void
    {
        $count = 0;
        $name = 'a';

        $byReference = static function () use (
            $name,
            &$count,
        ): void {
            ++$count;
        };
        $byValue = static function () use ($name): string {
            return $name;
        };
        $arrow = static fn (): string => $name;

        $byReference();
        $byValue();
        $arrow();
    }
}
