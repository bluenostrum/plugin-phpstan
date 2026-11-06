<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture;

final class ClosureUseByReferenceClass
{
    public function run(): void
    {
        $count = 0;
        $name = 'a';
        $name2 = 'b';

        $byReference = static function () use (
            $name,
            &$count,
            &$name2,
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
