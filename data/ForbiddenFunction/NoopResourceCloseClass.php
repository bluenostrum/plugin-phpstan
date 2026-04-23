<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

use CurlHandle;

final class NoopResourceCloseClass
{
    public function run(CurlHandle $ch): void
    {
        curl_close($ch);
    }
}
