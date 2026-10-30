<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\VendorBoundary\Billing\Service;

use AcmeVendor\Legacy\OldClient;
use AcmeVendor\Mailer\Mailer; // error on this line — vendor not allowed
use AcmeVendor\Payments\Gateway;
use AcmeVendor\PaymentsExtra\Processor; // error on this line — prefix must match whole segments
use Bluenostrum\PhpStan\Tests\Rule\Fixture\VendorBoundary\Account\Entity\Account;
use RuntimeException;
use SharedVendor\Assert\Assert;
use TestVendor\TestKit\TestCase; // error on this line — dev-only vendor in production code

use function json_encode;

// Exercises allowed, exempt, internal, global and forbidden vendor imports.
class PaymentGateway
{
    public function charge(Gateway $gateway, Account $account): string
    {
        Assert::notNull($gateway);

        $encoded = json_encode([$account, new OldClient(), new Mailer(), new Processor(), new TestCase()]);

        if ($encoded === false) {
            throw new RuntimeException('encoding failed');
        }

        return $encoded;
    }
}
