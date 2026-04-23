<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class ParseUrlClass
{
    public function run(string $url): mixed
    {
        return parse_url($url);
    }
}
