<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ModuleBoundary\Catalog;

use Bluenostrum\PhpStan\Tests\Rule\Fixture\ModuleBoundary\Authorization\Guard;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\ModuleBoundary\Billing\Entity\Invoice; // error on this line
use Bluenostrum\PhpStan\Tests\Rule\Fixture\ModuleBoundary\Catalog\Repository\PlanRepository;

final class CatalogFacade
{
}
