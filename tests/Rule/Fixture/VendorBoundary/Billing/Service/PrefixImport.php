<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\VendorBoundary\Billing\Service;

use AcmeVendor\Payments; // no error — the allowed prefix itself

final class PrefixImport
{
}
