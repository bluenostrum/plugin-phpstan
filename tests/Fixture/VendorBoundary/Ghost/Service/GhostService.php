<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\VendorBoundary\Ghost\Service;

use AcmeVendor\Anything\Thing; // error on this line — module allows no vendors of its own

// Governed module with an empty vendor allowlist.
class GhostService
{
    public function run(): Thing
    {
        return new Thing();
    }
}
