<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\ConfigurationAudit;
use Bluenostrum\PhpStan\Rule\ForbiddenAttributeRule;
use Bluenostrum\PhpStan\Rule\NoDieRule;
use Bluenostrum\PhpStan\Rule\NoEvalRule;
use Bluenostrum\PhpStan\Rule\NoGotoRule;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use stdClass;

use function array_replace;

#[CoversClass(ConfigurationAudit::class)]
final class ConfigurationAuditTest extends TestCase
{
    private const string ROOT = '/project';

    // A rule class no PHPStan version has: it stands for one the running version removed.
    private const string REMOVED_RULE = 'PHPStan\Rules\Removed\GoneRule';

    private const array RULES = [
        ForbiddenAttributeRule::class => 2,
        NoGotoRule::class => 1,
        self::REMOVED_RULE => 1,
        NoEvalRule::class => 1,
        NoDieRule::class => 1,
    ];

    private const array PARAMETERS = [
        'level' => 'max',
        'usedLevel' => 'max',
        'checkUninitializedProperties' => true,
        'treatPhpDocTypesAsCertain' => true,
        'polluteScopeWithLoopInitialAssignments' => false,
        'type_coverage.param' => 100,
        'type_coverage.param_type' => 99,
        'featureToggles.bleedingEdge' => false,
        'reportUnsafeArrayStringKeyCasting' => null,
        // Starts like the tightening exceptions.check, but is not below it.
        'exceptions.checkedExceptionsOnly' => false,
        // A parameter only a newer extension has.
        'doctrine.literalString' => false,
    ];

    private const array LISTS = [
        'universalObjectCratesClasses' => ['stdClass'],
        'earlyTerminatingMethodCalls' => [Assert::class => ['fail', 'markTestSkipped']],
    ];

    private const array RUNNING_RULES = [
        ForbiddenAttributeRule::class,
        NoGotoRule::class,
        ForbiddenAttributeRule::class,
        NoEvalRule::class,
        NoDieRule::class,
        'Acme\PhpStan\ExtraRule',
    ];

    private const string MISSING = ': restore the level, the strictRules switches and the extensions'
        . ' the shared configuration includes.';

    private function configuration(): ConfigurationAudit
    {
        return new ConfigurationAudit(self::RULES, self::PARAMETERS, self::LISTS);
    }

    /**
     * The parameters of a project that keeps the reference, turns more checks on, scopes what it
     * ignores and excludes, and analyses another directory besides; then the overrides.
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function parameters(array $overrides = []): array
    {
        return array_replace([
            'currentWorkingDirectory' => self::ROOT,
            'rootDir' => self::ROOT . '/vendor/phpstan/phpstan',
            'level' => 10,
            'usedLevel' => '10',
            'checkUninitializedProperties' => true,
            'treatPhpDocTypesAsCertain' => true,
            'polluteScopeWithLoopInitialAssignments' => false,
            'type_coverage' => ['param' => 100, 'param_type' => 100, 'return' => 100],
            'featureToggles' => ['bleedingEdge' => true],
            'reportUnsafeArrayStringKeyCasting' => 'detect',
            'exceptions' => ['checkedExceptionsOnly' => false, 'check' => ['missingCheckedExceptionInThrows' => true]],
            'universalObjectCratesClasses' => ['stdClass'],
            'earlyTerminatingMethodCalls' => [Assert::class => ['markTestSkipped']],
            'paths' => [self::ROOT . '/src', self::ROOT . '/tests/', self::ROOT . '/bin'],
            'excludePaths' => [
                'analyse' => [],
                'analyseAndScan' => [self::ROOT . '/tests/Fixture', self::ROOT . '/src/Legacy/*', self::ROOT . '/sr'],
            ],
            'ignoreErrors' => [
                ['identifier' => 'missingType.checkedException', 'path' => self::ROOT . '/tests/*'],
                [
                    'messages' => ['#Legacy#'],
                    'paths' => [self::ROOT . '/src/Legacy/Thing.php'],
                    'reportUnmatched' => true,
                ],
            ],
            'allConfigFiles' => [
                self::ROOT . '/vendor/bluenostrum/plugin-phpstan/extension.neon',
                self::ROOT . '/phpstan.neon',
            ],
        ], $overrides);
    }

    #[TestDox('A configuration that keeps the reference, runs more rules and turns more checks on passes')]
    public function testAConfigurationThatKeepsTheReferencePasses(): void
    {
        Assert::assertSame([], $this->weakenings());
    }

    #[TestDox('A level that is not a number or max is reported')]
    public function testANonNumericLevelIsReported(): void
    {
        Assert::assertSame(
            [
                'Parameter usedLevel is "highest/1", '
                    . 'but bluenostrum/plugin-phpstan runs with "max": remove the override.',
            ],
            $this->weakenings(['usedLevel' => 'highest/1']),
        );
    }

    #[TestDox('A rule that runs fewer times than the reference is reported')]
    public function testARuleWithFewerInstancesIsReported(): void
    {
        Assert::assertSame(
            [
                '1 of the rules bluenostrum/plugin-phpstan runs do not run here, among them '
                    . ForbiddenAttributeRule::class . self::MISSING,
            ],
            $this->weakenings(rules: [
                ForbiddenAttributeRule::class,
                NoGotoRule::class,
                NoEvalRule::class,
                NoDieRule::class,
            ]),
        );
    }

    #[TestDox("Entries added to a list that switches checks off are reported once each; the reference's own pass")]
    public function testEntriesAddedToGuardedListsAreReported(): void
    {
        Assert::assertSame(
            [
                'Parameter earlyTerminatingMethodCalls adds entries that switch checks off'
                    . ' (1, among them App\Kernel: abort): remove them.',
                'Parameter exceptions.uncheckedExceptionClasses adds entries that switch checks off (1, among them '
                    . 'Throwable): remove them.',
                'Parameter universalObjectCratesClasses adds entries that switch checks off (4, among them App\Crate, '
                    . 'App\A, App\B): remove them.',
            ],
            $this->weakenings([
                'earlyTerminatingMethodCalls' => [
                    Assert::class => ['fail'],
                    'App\Kernel' => ['abort', 'abort'],
                ],
                'universalObjectCratesClasses' => ['App\Crate', 'stdClass', 42, 'App\A', 'App\B', 'App\C'],
                'exceptions' => ['uncheckedExceptionClasses' => ['Throwable']],
            ]),
        );
    }

    #[TestDox('A changed, loosened or lowered parameter is reported; one the running PHPStan lacks is not held')]
    public function testEveryParameterThatLeavesTheReferenceIsReported(): void
    {
        Assert::assertSame(
            [
                'Parameter checkUninitializedProperties is "\\ufffd", '
                    . 'but bluenostrum/plugin-phpstan runs with true: remove the override.',
                'Parameter exceptions.checkedExceptionsOnly is true, '
                    . 'but bluenostrum/plugin-phpstan runs with false: remove the override.',
                'Parameter featureToggles.bleedingEdge is array, '
                    . 'but bluenostrum/plugin-phpstan runs with false: remove the override.',
                'Parameter level is 8, but bluenostrum/plugin-phpstan runs with "max": remove the override.',
                'Parameter polluteScopeWithLoopInitialAssignments is true, '
                    . 'but bluenostrum/plugin-phpstan runs with false: remove the override.',
                'Parameter treatPhpDocTypesAsCertain is null, '
                    . 'but bluenostrum/plugin-phpstan runs with true: remove the override.',
                'Parameter type_coverage.param is 99.0, '
                    . 'but bluenostrum/plugin-phpstan runs with 100: remove the override.',
                'Parameter type_coverage.param_type is "100", '
                    . 'but bluenostrum/plugin-phpstan runs with 99: remove the override.',
                'Parameter usedLevel is "5", but bluenostrum/plugin-phpstan runs with "max": remove the override.',
            ],
            $this->weakenings([
                'level' => 8,
                'usedLevel' => '5',
                'checkUninitializedProperties' => "\xB1",
                'treatPhpDocTypesAsCertain' => null,
                'polluteScopeWithLoopInitialAssignments' => true,
                'type_coverage' => ['param' => 99.0, 'param_type' => '100'],
                'featureToggles' => ['bleedingEdge' => [true]],
                'exceptions' => ['checkedExceptionsOnly' => true],
            ]),
        );
    }

    #[TestDox('An ignoreErrors entry with no path, a count, reportUnmatched off or covering all of src/ is reported')]
    public function testIgnoreErrorsEntriesThatReachTooFarAreReported(): void
    {
        Assert::assertSame(
            [
                'ignoreErrors entries name no path or paths (4, among them #Call to an undefined method#, '
                    . 'argument.type, #Dead code#): scope each to the files that need it.',
                'ignoreErrors entries count occurrences, as a baseline does (2, among them argument.type, '
                    . 'Unreachable.): fix the errors, or scope entries without count to the files that need them.',
                'ignoreErrors entries set reportUnmatched to false (1, among them #Dead code#): drop the setting, so '
                    . 'an ignore that no longer matches is reported.',
                'ignoreErrors entries cover all of src/ (3, among them #Unused#, Raw., missingType.iterableValue): '
                    . 'scope each to the files that need it.',
            ],
            $this->weakenings([
                'ignoreErrors' => [
                    '#Call to an undefined method#',
                    ['identifier' => 'argument.type', 'count' => 3],
                    ['message' => '#Dead code#', 'reportUnmatched' => false],
                    ['messages' => ['#Unused#'], 'path' => '*.php'],
                    [
                        'rawMessages' => ['Raw.'],
                        'paths' => [self::ROOT . '/src/Legacy.php', '*/src/*', self::ROOT . '/src'],
                    ],
                    ['rawMessage' => 'Unreachable.', 'path' => self::ROOT . '/src/Thing.php', 'count' => 2],
                    ['identifiers' => ['missingType.iterableValue'], 'path' => '*.php'],
                    [
                        'identifier' => 'missingType.checkedException',
                        'paths' => [self::ROOT . '/tests', self::ROOT . '/src/Legacy/*'],
                    ],
                    ['messages' => []],
                ],
            ]),
        );
    }

    #[TestDox('Rules missing or run fewer times are counted, three named; a rule class PHPStan lacks is not missed')]
    public function testMissingRulesAreReported(): void
    {
        Assert::assertSame(
            [
                '5 of the rules bluenostrum/plugin-phpstan runs do not run here, among them '
                . ForbiddenAttributeRule::class . ', ' . NoGotoRule::class . ', ' . NoEvalRule::class . self::MISSING,
            ],
            $this->weakenings(rules: ['Acme\PhpStan\ExtraRule']),
        );
    }

    #[TestDox('No file is reported when no configuration of the project is known')]
    public function testNoFileIsReportedWithoutAProjectConfiguration(): void
    {
        Assert::assertNull($this->configuration()->reportedFile($this->parameters([
            'allConfigFiles' => [
                'phar:///opt/phpstan.phar/conf/config.neon',
                self::ROOT . '/vendor/acme/extension.neon',
            ],
        ])));
    }

    #[TestDox('A kind of ignoreErrors problem is reported on its own when the others are absent')]
    public function testOneKindOfIgnoreErrorsProblemIsReportedAlone(): void
    {
        Assert::assertSame(
            [
                'ignoreErrors entries count occurrences, as a baseline does (1, among them argument.type): '
                    . 'fix the errors, or scope entries without count to the files that need them.',
            ],
            $this->weakenings([
                'ignoreErrors' => [
                    ['identifier' => 'argument.type', 'path' => self::ROOT . '/src/Thing.php', 'count' => 1],
                ],
            ]),
        );
    }

    #[TestDox('Analysed paths that keep src/ but drop tests/ are reported, from a working directory ending in a slash')]
    public function testPathsThatDropOnlyTestsAreReported(): void
    {
        Assert::assertSame(
            [
                'Parameter paths no longer holds tests/, which bluenostrum/plugin-phpstan analyses: '
                    . 'add to paths instead of replacing it.',
            ],
            $this->weakenings(['currentWorkingDirectory' => self::ROOT . '/', 'paths' => [self::ROOT . '/src']]),
        );
    }

    #[TestDox('Replaced analysed paths, and excludes of src/ or tests/ in any spelling, even optional, are reported')]
    public function testPathsThatDropTheStandardDirectoriesAreReported(): void
    {
        $optional       = new stdClass();
        $optional->path = self::ROOT . '/src';

        Assert::assertSame(
            [
                'Parameter paths no longer holds src/, which bluenostrum/plugin-phpstan analyses: '
                    . 'add to paths instead of replacing it.',
                'Parameter paths no longer holds tests/, which bluenostrum/plugin-phpstan analyses: '
                    . 'add to paths instead of replacing it.',
                'Parameter excludePaths covers all of tests/: exclude only the files that need it.',
                'Parameter excludePaths covers all of src/: exclude only the files that need it.',
            ],
            $this->weakenings([
                'paths' => [self::ROOT . '/src/Domain'],
                'excludePaths' => [
                    'analyse' => [42, self::ROOT . '/tests/**', self::ROOT . '/tests/Fixture'],
                    'analyseAndScan' => [$optional],
                ],
            ]),
        );
    }

    #[TestDox('Problems go on the first configuration file outside an archive and vendor/, wherever the project lives')]
    public function testTheReportedFileIsTheProjectConfiguration(): void
    {
        $root = '/srv/vendor/app';

        Assert::assertSame(
            $root . '/vendor.neon',
            $this->configuration()->reportedFile($this->parameters([
                'rootDir' => $root . '/vendor/phpstan/phpstan',
                'allConfigFiles' => [
                    false,
                    'phar://' . $root . '/vendor/phpstan/phpstan/phpstan.phar/conf/config.neon',
                    $root . '/vendor/acme/extension.neon',
                    $root . '/vendor.neon',
                    $root . '/phpstan.neon',
                    $root . '/phpstan.local.neon',
                ],
            ])),
        );
    }

    /**
     * @param array<string, mixed>     $overrides
     * @param array<array-key, string> $rules
     *
     * @return list<string>
     */
    private function weakenings(array $overrides = [], array $rules = self::RUNNING_RULES): array
    {
        return $this->configuration()->weakenings($this->parameters($overrides), $rules);
    }
}
