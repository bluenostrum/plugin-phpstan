<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\AnalysedFileCollector;
use Bluenostrum\PhpStan\Rule\ConfigurationAudit;
use Bluenostrum\PhpStan\Rule\NoWeakenedConfigurationRule;
use Override;
use PHPStan\Analyser\Error;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function array_fill;
use function array_filter;
use function array_map;
use function array_values;
use function count;

/**
 * Runs the rule extension.neon registers, on the container PHPStan builds from it.
 *
 * @extends RuleTestCase<NoWeakenedConfigurationRule>
 */
#[CoversClass(NoWeakenedConfigurationRule::class)]
#[CoversClass(AnalysedFileCollector::class)]
final class NoWeakenedConfigurationRuleTest extends RuleTestCase
{
    private const string FIXTURE = __DIR__ . '/Fixture/NoWeakenedConfiguration/AnalysedClass.php';

    /** @return list<string> */
    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../extension.neon',
            __DIR__ . '/Fixture/NoWeakenedConfiguration/phpstan.neon',
            __DIR__ . '/Fixture/NoWeakenedConfiguration/phpstan-baseline.neon',
        ];
    }

    #[Override]
    protected function getCollectors(): array
    {
        return array_values(array_filter(
            self::getContainer()->getServicesByTag('phpstan.collector'),
            static fn (mixed $collector): bool => $collector instanceof AnalysedFileCollector,
        ));
    }

    #[Override]
    protected function getRule(): Rule
    {
        $rules = array_values(array_filter(
            self::getContainer()->getServicesByTag('phpstan.rules.rule'),
            static fn (mixed $rule): bool => $rule instanceof NoWeakenedConfigurationRule,
        ));

        Assert::assertCount(1, $rules, 'extension.neon must register NoWeakenedConfigurationRule once.');

        return $rules[0];
    }

    #[TestDox('extension.neon registers the rule and its collector once each')]
    public function testExtensionNeonRegistersTheRuleAndItsCollector(): void
    {
        // getRule() asserts the one rule.
        $this->getRule();

        Assert::assertCount(1, $this->getCollectors());
    }

    #[TestDox("The rule reports the running configuration's problems, unignorably, on the project configuration")]
    public function testTheRuleReportsTheProblemsOfTheRunningConfiguration(): void
    {
        $file = ConfigurationAudit::againstReference()->reportedFile(self::getContainer()->getParameters());

        Assert::assertStringEndsWith('/plugin-phpstan/extension.neon', (string) $file);

        $errors = $this->gatherAnalyserErrors([self::FIXTURE]);

        Assert::assertSame(
            array_fill(0, count($errors), [$file, false, 'bluenostrum.configuration.weakened']),
            array_map(
                static fn (Error $error): array => [
                    $error->getFilePath(),
                    $error->canBeIgnored(),
                    $error->getIdentifier(),
                ],
                $errors,
            ),
        );

        $messages = array_map(static fn (Error $error): string => $error->getMessage(), $errors);

        foreach (
            [
                '1 of the rules bluenostrum/plugin-phpstan runs do not run here, among them '
                    . 'PHPStan\Rules\Properties\UninitializedPropertyRule:'
                    . ' restore the level, the strictRules switches and the extensions'
                    . ' the shared configuration includes.',
                'Parameter checkUninitializedProperties is false, '
                    . 'but bluenostrum/plugin-phpstan runs with true: remove the override.',
                'Parameter usedLevel is "0", but bluenostrum/plugin-phpstan runs with "max": remove the override.',
                'ignoreErrors entries count occurrences, as a baseline does (1, among them missingType.iterableValue): '
                    . 'fix the errors, or scope entries without count to the files that need them.',
            ] as $expected
        ) {
            Assert::assertContains($expected, $messages);
        }
    }
}
