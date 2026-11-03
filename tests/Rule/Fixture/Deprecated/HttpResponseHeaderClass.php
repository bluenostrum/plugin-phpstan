<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Deprecated;

final class HttpResponseHeaderClass
{
    public function run(): array
    {
        file_get_contents('https://example.com');

        return $http_response_header;
    }
}
