<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Tls;

use Closure;
use CurlHandle;

final class EnabledOptions
{
    public function curl(CurlHandle $handle, bool $verify): void
    {
        curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, $verify);
        curl_setopt($handle, CURLOPT_TIMEOUT, 0);
        curl_setopt($handle, CURLOPT_SSL_VERIFYPEER);
        curl_setopt_array($handle, [CURLOPT_SSL_VERIFYPEER => true, CURLOPT_FOLLOWLOCATION => false]);
    }

    /** @return array<int|string, bool|int|string> */
    public function options(bool $verify): array
    {
        return [
            'verify' => true,
            'verify_peer' => $verify,
            'timeout' => false,
            'verify_peer_name' => true,
            'verify_depth' => 0,
            1 => false,
            'unrelated',
        ];
    }

    public function otherFunction(CurlHandle $handle): string
    {
        return sprintf($handle, CURLOPT_SSL_VERIFYPEER, false);
    }

    public function dynamicCall(string $function, CurlHandle $handle): void
    {
        $function($handle, CURLOPT_SSL_VERIFYPEER, false);
    }

    public function firstClassCallable(): Closure
    {
        return curl_setopt(...);
    }
}
