<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\SensitiveParameterInheritanceRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<SensitiveParameterInheritanceRule> */
#[CoversClass(SensitiveParameterInheritanceRule::class)]
final class SensitiveParameterInheritanceRuleTest extends RuleTestCase
{
    private const string NAMESPACE = 'Bluenostrum\PhpStan\Tests\Rule\Data\Sensitive\\';

    #[Override]
    protected function getRule(): Rule
    {
        return new SensitiveParameterInheritanceRule();
    }

    private function message(string $parameter, string $class, string $method, string $ancestor): string
    {
        return sprintf(
            'Parameter $%1$s of %2$s::%3$s() must be marked #[\SensitiveParameter] like %4$s::%3$s() marks it;'
            . ' PHP does not inherit the attribute.',
            $parameter,
            self::NAMESPACE . $class,
            $method,
            self::NAMESPACE . $ancestor,
        );
    }

    #[TestDox('Overrides dropping an inherited mark are flagged')]
    public function testOverridesDroppingAnInheritedMarkAreFlagged(): void
    {
        // A renamed parameter is matched by position; a constructor is not
        // compared with its parent class; a private parent method is not
        // overridden.
        $this->analyse(
            [__DIR__ . '/../data/Sensitive/SensitiveParameterInheritanceFixture.php'],
            [
                [$this->message('input', 'SensitiveParameterInheritanceFixture', 'hash', 'Hasher'), 15],
                [$this->message('key', 'SensitiveParameterInheritanceFixture', 'sign', 'Signer'), 20],
            ],
        );
    }
}
