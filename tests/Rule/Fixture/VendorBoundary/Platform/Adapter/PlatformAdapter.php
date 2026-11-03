<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\VendorBoundary\Platform\Adapter;

use AcmeVendor\Mailer\Mailer; // no error — module Platform is not governed
use TestVendor\TestKit\TestCase; // no error — module Platform is not governed

// Non-governed module: vendor imports are unrestricted.
class PlatformAdapter
{
    public function send(): void
    {
        new Mailer();
        new TestCase();
    }
}
