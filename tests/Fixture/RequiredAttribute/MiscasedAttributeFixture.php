<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\RequiredAttribute;

// NEGATIVE: miscased short reference to the required attribute — NOT flagged
#[POLICYATTRIBUTE]
class ShortMiscasedService
{
}

// NEGATIVE: miscased fully-qualified reference to the required attribute — NOT flagged
#[\BLUENOSTRUM\PhpStan\Tests\Rule\Fixture\REQUIREDATTRIBUTE\policyattribute]
class QualifiedMiscasedService
{
}

// POSITIVE: miscased reference to a different attribute — flagged
#[UNRELATEDATTRIBUTE]
class MiscasedUnrelatedService
{
}

// POSITIVE: unresolvable attribute that is not the required one — flagged
#[MissingAttribute]
class UnresolvableAttributeService
{
}
