<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoUtf8EncodeDecodeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoUtf8EncodeDecodeRule> */
final class NoUtf8EncodeDecodeRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoUtf8EncodeDecodeRule();
    }

    public function testForbidsUtf8EncodeDecode(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/Utf8EncodeDecodeClass.php'], [
            [
                'Use of utf8_encode() is not allowed. Use mb_convert_encoding() instead.',
                11,
            ],
            [
                'Use of utf8_decode() is not allowed. Use mb_convert_encoding() instead.',
                16,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
