<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class MailClass
{
    public function run(): bool
    {
        return mail('someone@example.com', 'Subject', 'Message');
    }
}
