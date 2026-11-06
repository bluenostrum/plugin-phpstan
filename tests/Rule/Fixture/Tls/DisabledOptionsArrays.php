<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Tls;

use CurlHandle;

final class DisabledOptionsArrays
{
    public function curl(CurlHandle $handle): bool
    {
        return curl_setopt_array($handle, [
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            \CURLOPT_PROXY_SSL_VERIFYPEER => false,
        ]);
    }

    /** @return resource */
    public function stream()
    {
        return stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);
    }

    /** @return array<string, bool> */
    public function guzzle(): array
    {
        return ['verify' => false];
    }

    /** @return array<string, bool> */
    public function symfony(): array
    {
        return ['verify_host' => false];
    }
}
