<?php

declare(strict_types=1);

namespace {
    use AcmeVendor\Mailer\Mailer; // no error — global code

    final class VendorBoundaryGlobalImporter
    {
    }
}

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Outside {
    use AcmeVendor\Mailer\Mailer; // no error — outside the root

    final class VendorBoundaryOutsideImporter
    {
    }
}
