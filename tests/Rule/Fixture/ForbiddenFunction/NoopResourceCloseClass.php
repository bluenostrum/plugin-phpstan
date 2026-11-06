<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

use CurlHandle;
use OpenSSLAsymmetricKey;
use OpenSSLCertificate;

final class NoopResourceCloseClass
{
    public function run(CurlHandle $ch): void
    {
        curl_close($ch);
    }

    public function freeKey(OpenSSLAsymmetricKey $key): void
    {
        openssl_free_key($key);
    }

    public function freePrivateKey(OpenSSLAsymmetricKey $key): void
    {
        openssl_pkey_free($key);
    }

    public function freeCertificate(OpenSSLCertificate $certificate): void
    {
        openssl_x509_free($certificate);
    }
}
