<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\VendorBoundary\Billing\Tests;

use AcmeVendor\Cache\ArrayCache;
use AcmeVendor\Mailer\Mailer; // error on this line — forbidden vendor stays forbidden in dev code
use AcmeVendor\Payments\Gateway;
use SharedVendor\Assert\Assert;
use TestVendor\TestKit\TestCase;

// Dev namespace: dev-only vendors become available, forbidden ones do not.
class PaymentGatewayTest extends TestCase
{
    public function testCharge(): void
    {
        Assert::notNull(new Gateway());
        Assert::notNull(new ArrayCache());
        Assert::notNull(new Mailer());
    }
}
