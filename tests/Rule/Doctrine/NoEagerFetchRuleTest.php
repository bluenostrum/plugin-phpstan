<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Doctrine;

use Bluenostrum\PhpStan\Rule\Doctrine\AttributeReader;
use Bluenostrum\PhpStan\Rule\Doctrine\NoEagerFetchRule;
use Doctrine\ORM\Mapping\ManyToMany;
use Doctrine\ORM\Mapping\ManyToOne;
use Doctrine\ORM\Mapping\OneToMany;
use Doctrine\ORM\Mapping\OneToOne;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use ReflectionMethod;

use function sprintf;

/** @extends RuleTestCase<NoEagerFetchRule> */
#[CoversClass(NoEagerFetchRule::class)]
#[CoversClass(AttributeReader::class)]
final class NoEagerFetchRuleTest extends RuleTestCase
{
    private function eager(string $attribute): string
    {
        return sprintf(
            "#[%s] must not set fetch: 'EAGER'; leave the association lazy"
            . ' and fetch-join it in the query that needs it.',
            $attribute,
        );
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new NoEagerFetchRule();
    }

    /** @return iterable<string, array{class-string, int}> */
    public static function provideParameters(): iterable
    {
        yield 'ManyToMany' => [ManyToMany::class, 4];
        yield 'ManyToOne' => [ManyToOne::class, 2];
        yield 'OneToMany' => [OneToMany::class, 3];
        yield 'OneToOne' => [OneToOne::class, 4];
    }

    #[TestDox('Eager fetches are flagged, by name or position, in any case')]
    public function testEagerFetchesAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/EagerFetches.php'], [
            [$this->eager('ManyToOne'), 12],
            [$this->eager('ManyToOne'), 15],
            [$this->eager('OneToOne'), 18],
            [$this->eager('OneToMany'), 22],
            [$this->eager('ManyToMany'), 26],
            [$this->eager('ManyToMany'), 30],
        ]);
    }

    /**
     * Pin the position of `fetch` in each association against the installed ORM.
     *
     * @param class-string $attributeClass
     */
    #[DataProvider('provideParameters')]
    #[TestDox('Fetch is where the rule expects it')]
    public function testFetchIsWhereTheRuleExpectsIt(string $attributeClass, int $position): void
    {
        $parameters = new ReflectionMethod($attributeClass, '__construct')->getParameters();

        Assert::assertArrayHasKey($position, $parameters);

        Assert::assertSame('fetch', $parameters[$position]->getName());
    }

    #[TestDox('Lazy associations, other positional parameters and homonyms pass')]
    public function testLazyAssociationsPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/LazyFetches.php'], []);
    }

    #[TestDox('Other attributes and homonyms are ignored')]
    public function testOtherAttributesAndHomonymsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/OtherAttributes.php'], []);
    }
}
