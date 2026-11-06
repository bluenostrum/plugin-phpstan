<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class InfoDisclosureClass
{
    public function info(): bool
    {
        return phpinfo();
    }

    public function highlight(): string|bool
    {
        return highlight_file(__FILE__, true);
    }

    public function source(): string|bool
    {
        return show_source(__FILE__, true);
    }

    public function system(): string
    {
        return php_uname();
    }
}
