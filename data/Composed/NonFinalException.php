<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Composed;

use bluenostrum\Core\Exception\Exception;
use RuntimeException;

class NonFinalException extends RuntimeException implements Exception
{
}
