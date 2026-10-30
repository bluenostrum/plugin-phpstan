<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class ParseUrlClass
{
    public function run(string $url): mixed
    {
        return parse_url($url);
    }
}
