<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Security;

use Bluenostrum\PhpStan\Rule\Security\NoWeakHashAlgorithmRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoWeakHashAlgorithmRule> */
#[CoversClass(NoWeakHashAlgorithmRule::class)]
final class NoWeakHashAlgorithmRuleTest extends RuleTestCase
{
    private const string ADVICE = 'is not allowed. Use sha256 or stronger, or password_hash() for passwords.';

    #[Override]
    protected function getRule(): Rule
    {
        return new NoWeakHashAlgorithmRule();
    }

    #[TestDox('Strong, unresolved and non-hash calls pass')]
    public function testStrongUnresolvedAndNonHashCallsPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Hash/StrongAlgorithms.php'], []);
    }

    #[TestDox('Weak algorithms are reported by their lowercased name, however the argument is passed')]
    public function testWeakAlgorithmsAreReported(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Hash/WeakAlgorithms.php'], [
            ['The md5 algorithm of hash() ' . self::ADVICE, 11],
            ['The sha1 algorithm of hash() ' . self::ADVICE, 16],
            ['The sha1 algorithm of hash_hmac() ' . self::ADVICE, 21],
            ['The crc32b algorithm of hash_file() ' . self::ADVICE, 26],
            ['The md5 algorithm of hash() ' . self::ADVICE, 31],
            ['The md4 algorithm of hash() ' . self::ADVICE, 36],
            ['The md5 algorithm of hash() ' . self::ADVICE, 41],
            ['The md5 algorithm of hash() ' . self::ADVICE, 46],
            ['The sha1 algorithm of hash() ' . self::ADVICE, 46],
        ]);
    }
}
