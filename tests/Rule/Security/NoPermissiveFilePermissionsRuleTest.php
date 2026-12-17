<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Security;

use Bluenostrum\PhpStan\Rule\Security\NoPermissiveFilePermissionsRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<NoPermissiveFilePermissionsRule> */
#[CoversClass(NoPermissiveFilePermissionsRule::class)]
final class NoPermissiveFilePermissionsRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoPermissiveFilePermissionsRule();
    }

    private function mask(int $mask): string
    {
        return sprintf(
            'umask() with 0o%o leaves new files and directories writable by every user.'
            . ' Keep the world-write bit masked, e.g. 0o022.',
            $mask,
        );
    }

    private function mode(string $function, int $mode): string
    {
        return sprintf(
            '%s() with 0o%o makes the path writable by every user.'
            . ' Grant the owner and the group only, e.g. 0o640 for a file or 0o750 for a directory.',
            $function,
            $mode,
        );
    }

    #[TestDox('Restricted modes, masks that clear world-write, and unresolved or other calls pass')]
    public function testRestrictedPermissionsPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Permissions/RestrictedPermissions.php'], []);
    }

    #[TestDox('World-writable modes and masks that keep world-write are reported, by position or name')]
    public function testWorldWritablePermissionsAreReported(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Permissions/WorldWritable.php'], [
            [$this->mode('chmod', 0o777), 11],
            [$this->mode('mkdir', 0o666), 16],
            [$this->mode('chmod', 0o666), 21],
            [$this->mask(0), 26],
            [$this->mask(0o001), 31],
            [$this->mode('chmod', 0o777), 36],
            [$this->mode('chmod', 0o777), 41],
            [$this->mode('chmod', 0o777), 46],
            [$this->mode('chmod', 0o777), 51],
            [$this->mode('chmod', 0o666), 51],
        ]);
    }
}
