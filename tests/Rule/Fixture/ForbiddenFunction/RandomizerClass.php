<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class RandomizerClass
{
    /** @param list<int> $items */
    public function shuffled(array $items): bool
    {
        return shuffle($items);
    }

    /** @param non-empty-array<int> $items */
    public function pick(array $items): int|string
    {
        return array_rand($items);
    }

    public function scrambled(string $text): string
    {
        return str_shuffle($text);
    }
}
