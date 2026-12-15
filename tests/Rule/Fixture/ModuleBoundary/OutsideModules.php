<?php

declare(strict_types=1);

namespace {
    use Bluenostrum\PhpStan\Tests\Rule\Fixture\ModuleBoundary\Billing\Entity\Invoice; // no error — global code

    final class ModuleBoundaryGlobalImporter
    {
    }
}

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Outside {
    use Bluenostrum\PhpStan\Tests\Rule\Fixture\ModuleBoundary\Billing\Entity\Invoice; // no error — outside the root

    final class ModuleBoundaryOutsideImporter
    {
    }
}

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ModuleBoundary {
    use Bluenostrum\PhpStan\Tests\Rule\Fixture\ModuleBoundary\Billing\Entity\Invoice; // no error — the root is no module

    final class ModuleBoundaryRootImporter
    {
    }
}
