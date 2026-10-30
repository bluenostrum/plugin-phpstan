<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

use CurlHandle;

final class NoopResourceCloseClass
{
    public function run(CurlHandle $ch): void
    {
        curl_close($ch);
    }
}
