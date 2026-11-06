<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class LibxmlDisableEntityLoaderClass
{
    public function run(): bool
    {
        return libxml_disable_entity_loader(true);
    }
}
