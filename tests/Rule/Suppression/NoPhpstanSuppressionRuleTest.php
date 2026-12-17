<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Suppression;

use Bluenostrum\PhpStan\Rule\Suppression\NoPhpstanSuppressionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoPhpstanSuppressionRule> */
#[CoversClass(NoPhpstanSuppressionRule::class)]
final class NoPhpstanSuppressionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoPhpstanSuppressionRule();
    }

    #[TestDox('Allows class without suppression')]
    public function testAllowsClassWithoutSuppression(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/NoSuppressionClass.php'], []);
    }

    /**
     * PHPStan reports each ignore that matches no error as well; the comments ignoring their own
     * line find the suppression error there and still leave it reported.
     */
    #[TestDox('Reports each line holding a PHPStan suppression once, even where the comment ignores its own line')]
    public function testReportsEverySuppressionOnce(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Suppression/PhpstanSuppressions.php'], [
            ['Suppressing PHPStan errors with @phpstan-ignore is not allowed.', 10],
            ['No error with identifier missingType.return is reported on line 11.', 11],
            ['Suppressing PHPStan errors with @phpstan-ignore is not allowed.', 13],
            ['No error to ignore is reported on line 13.', 13],
            ['Suppressing PHPStan errors with @phpstan-ignore is not allowed.', 14],
            ['No error with identifier bluenostrum.suppression.phpstan is reported on line 14.', 14],
            ['Suppressing PHPStan errors with @phpstan-ignore is not allowed.', 16],
            ['No error to ignore is reported on line 17.', 17],
            ['Suppressing PHPStan errors with @phpstan-ignore is not allowed.', 22],
            ['No error to ignore is reported on line 22.', 22],
            ['No error to ignore is reported on line 23.', 23],
        ]);
    }
}
