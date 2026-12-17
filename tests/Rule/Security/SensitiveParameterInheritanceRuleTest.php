<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Security;

use Bluenostrum\PhpStan\Rule\Security\SensitiveParameterInheritanceRule;
use Bluenostrum\PhpStan\Rule\Security\SensitiveParameterMarker;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<SensitiveParameterInheritanceRule> */
#[CoversClass(SensitiveParameterInheritanceRule::class)]
#[CoversClass(SensitiveParameterMarker::class)]
final class SensitiveParameterInheritanceRuleTest extends RuleTestCase
{
    private const string FIXTURE_NAMESPACE = 'Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\\';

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
            self::FIXTURE_NAMESPACE . $class,
            $method,
            self::FIXTURE_NAMESPACE . $ancestor,
        );
    }

    #[TestDox('Every interface and parent declaring the method is searched for a mark')]
    public function testEveryInterfaceAndParentDeclaringTheMethodIsSearchedForAMark(): void
    {
        // Labelled declares neither hash() nor a marked constructor, and
        // KeyRing::verify() leaves $key unmarked where Signer::verify() marks
        // it: the search goes on past each of them. Every unmarked parameter is
        // reported, also after a marked one.
        $this->analyse(
            [__DIR__ . '/../Fixture/Sensitive/SensitiveParameterKeyRingFixture.php'],
            [
                [$this->message('secret', 'SensitiveParameterKeyRingFixture', '__construct', 'KeyRing'), 11],
                [$this->message('input', 'SensitiveParameterKeyRingFixture', 'hash', 'Hasher'), 15],
                [$this->message('key', 'SensitiveParameterKeyRingFixture', 'verify', 'Signer'), 20],
                [$this->message('new', 'SensitiveParameterKeyRingFixture', 'exchange', 'KeyRing'), 25],
                [$this->message('old', 'SensitiveParameterKeyRingFixture', 'rekey', 'KeyRing'), 29],
                [$this->message('new', 'SensitiveParameterKeyRingFixture', 'rekey', 'KeyRing'), 29],
            ],
        );
    }

    #[TestDox('Overrides dropping an inherited mark are flagged')]
    public function testOverridesDroppingAnInheritedMarkAreFlagged(): void
    {
        // A renamed parameter is matched by position; a constructor is not
        // compared with its parent class; a private parent method is not
        // overridden. The error points at the parameter's line, not the
        // method's.
        $this->analyse(
            [__DIR__ . '/../Fixture/Sensitive/SensitiveParameterInheritanceFixture.php'],
            [
                [$this->message('input', 'SensitiveParameterInheritanceFixture', 'hash', 'Hasher'), 15],
                [$this->message('key', 'SensitiveParameterInheritanceFixture', 'sign', 'Signer'), 21],
            ],
        );
    }
}
