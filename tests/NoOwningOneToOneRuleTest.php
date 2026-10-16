<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoOwningOneToOneRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

use function sprintf;

/** @extends RuleTestCase<NoOwningOneToOneRule> */
final class NoOwningOneToOneRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoOwningOneToOneRule();
    }

    public function testInverseIdentifierAndCompositeOneToOnesPass(): void
    {
        $this->analyse([__DIR__ . '/../data/Doctrine/OneToOneSides.php'], []);
    }

    public function testOwningSingleColumnOneToOnesAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../data/Doctrine/OwningOneToOne.php'], [
            [$this->message('OneToOne', '$settings'), 17],
            [$this->message('onetoone', '$avatar'), 20],
            [$this->message('OneToOne', '$cover'), 24],
            [$this->message('OneToOne', '$banner'), 28],
        ]);
    }

    public function testOtherAttributesAndHomonymsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/Doctrine/OtherAttributes.php'], []);
    }

    private function message(string $attribute, string $property): string
    {
        return sprintf(
            '#[%s] on %s owns a single join column, which Doctrine backs with a UNIQ_<hash> index it names itself;'
            . ' map it as #[ManyToOne] with a named #[UniqueConstraint] on the column instead.',
            $attribute,
            $property,
        );
    }
}
