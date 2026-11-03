<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\RequiredAttribute;

use Attribute;

// (a) NEGATIVE: class declaring the required attribute — NOT flagged
#[PolicyAttribute]
class AnnotatedService
{
}

// (b) POSITIVE: concrete class without the attribute — flagged
class PlainService
{
}

// (c) NEGATIVE: abstract class — NOT flagged
abstract class ServiceTemplate
{
}

// (d) NEGATIVE: interface — NOT flagged
interface ServiceContract
{
}

// (e) NEGATIVE: trait — NOT flagged
trait ServiceBehaviour
{
}

// (f) POSITIVE: a different attribute does not satisfy the requirement — flagged
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class UnrelatedAttribute
{
}

#[UnrelatedAttribute]
class OtherwiseAnnotatedService
{
}
