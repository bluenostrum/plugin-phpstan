<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Tls;

use CurlHandle;

final class DisabledCurlSetopt
{
    public function peer(CurlHandle $handle): void
    {
        curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
    }

    public function host(CurlHandle $handle): void
    {
        \curl_setopt($handle, \CURLOPT_SSL_VERIFYHOST, 0);
    }

    public function proxy(CurlHandle $handle): void
    {
        CURL_SETOPT($handle, CURLOPT_PROXY_SSL_VERIFYHOST, false);
    }
}
