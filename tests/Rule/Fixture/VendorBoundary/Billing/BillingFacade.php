<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\VendorBoundary\Billing;

use AcmeVendor\Mailer\Mailer; // error on this line
use AcmeVendor\Payments\Gateway;

final class BillingFacade
{
}
