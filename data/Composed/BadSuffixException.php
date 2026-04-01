<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Composed;

use bluenostrum\Core\Exception\Exception;
use RuntimeException;

final class BadSuffixException extends RuntimeException implements Exception
{
}
