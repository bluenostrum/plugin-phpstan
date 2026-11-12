<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests;

use Bluenostrum\Composer\InvalidSettings;
use Bluenostrum\Composer\Project;
use Bluenostrum\PhpStan\Settings;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

use function implode;
use function mkdir;

#[CoversClass(Settings::class)]
final class SettingsTest extends TestCase
{
    private const string AT = 'extra.bluenostrum.phpstan';

    private const string KEYS = 'paths, excludePaths, ignoreErrors, stubFiles, includes, rules and services';

    private const string OUTSIDE = '", which is no path inside the project: name one relative to the root,'
        . ' without "..".';

    private const string NO_EXTENSION = '", which is no extension of a bluenostrum package: include a .neon file under'
        . " vendor/bluenostrum/, or the project's own extension.neon at the root.";

    private const array EXCLUSION = ['paths' => ['tests/Fixture'], 'reason' => 'Fixtures hold code the rules report.'];

    private const array IGNORE = [
        'identifier' => 'missingType.checkedException',
        'paths' => ['tests/*'],
        'reason' => 'Tests need not declare what they throw.',
    ];

    /**
     * Asserts that the project's settings are refused with exactly these problems, the whole
     * message from start to end, nothing more.
     *
     * @param non-empty-list<string> $problems
     */
    private function assertRefused(Project $project, array $problems): void
    {
        try {
            Settings::of($project);
        } catch (InvalidSettings $invalidSettings) {
            Assert::assertSame(
                $project->file() . " weakens the PHPStan configuration:\n- " . implode("\n- ", $problems),
                $invalidSettings->getMessage(),
            );

            return;
        }

        Assert::fail('The settings were taken.');
    }

    /**
     * A project with src/, tests/, bin/ (with a dotfile), public/ and resources/migrations/, a
     * docs/ directory with names holding *, ?, [ and ], the srcs/ and tes/ siblings of the
     * analysed paths, two stub files, the framework's extension and its own, whose composer.json
     * holds the settings and the paths every tool leaves alone.
     */
    private function project(TemporaryProject $directory, mixed $settings, mixed $exclude = null): Project
    {
        $directory->composer(['extra' => ['bluenostrum' => ['phpstan' => $settings, 'exclude' => $exclude]]]);

        $files = [
            'src/A.php',
            'src/Legacy/B.php',
            'tests/ATest.php',
            'tests/Fixture/C.php',
            'bin/console',
            'bin/.keep',
            'public/index.php',
            'docs/a[b].php',
            'docs/ab.php',
            'docs/x?y/z.php',
            'docs/xzy/z.php',
            'docs/st*r.php',
            'docs/c]d.php',
            'resources/migrations/V1.php',
            'resources/stubs/symfony.php',
            'resources/stubs/twig.php',
            'docs/example.php',
            'srcs/D.php',
            'tes/E.php',
            'extension.neon',
            'vendor/bluenostrum/framework/extension.neon',
            'vendor/acme/tool/extension.neon',
            'resources/phpstan/local.neon',
        ];

        foreach ($files as $file) {
            $directory->write($file);
        }

        return Project::at($directory->root);
    }

    /** @return iterable<string, array{mixed, non-empty-list<string>}> */
    public static function provideRefusedSharedExclusions(): iterable
    {
        $at = 'extra.bluenostrum.exclude';

        $noList = $at . ' must be a list of exclusions, each an object of paths and reason.';

        $inside = '/: name the files or directories inside it that hold no code to check.';

        yield 'an object' => [['paths' => ['docs'], 'reason' => 'R.'], [$noList]];

        yield 'a string' => ['docs', [$noList]];

        yield 'entries that are no object' => [
            ['docs', [], ['paths' => ['docs'], 'reason' => 'R.']],
            [
                $at . '[0] must be an object of paths and reason.',
                $at . '[1] must be an object of paths and reason.',
            ],
        ];

        yield 'an entry with an unknown field, no paths and no reason' => [
            [['path' => 'docs']],
            [
                $at . '[0].path is no setting: an exclusion holds paths and reason.',
                $at . '[0].paths must list at least one path.',
                $at . '[0].reason must say why the paths hold no code to check: no exclusion goes without one.',
            ],
        ];

        yield 'an entry with empty paths and a blank reason, after a valid one' => [
            [['paths' => ['docs'], 'reason' => 'R.'], ['paths' => [], 'reason' => ' ']],
            [
                $at . '[1].paths must list at least one path.',
                $at . '[1].reason must say why the paths hold no code to check: no exclusion goes without one.',
            ],
        ];

        yield 'paths that are no list, or hold a blank or a number' => [
            [
                ['paths' => 'docs', 'reason' => 'R.'],
                ['paths' => [' '], 'reason' => 'R.'],
                ['paths' => ['docs', 1], 'reason' => 'R.'],
            ],
            [
                $at . '[0].paths must list at least one path.',
                $at . '[1].paths must hold paths only.',
                $at . '[2].paths must hold paths only.',
            ],
        ];

        yield 'paths outside the project, matching nothing and the whole project' => [
            [
                [
                    'paths' => ['/tmp/docs', '../docs', 'docs/../src', 'lib', 'resources/*.php', 'd*/*.txt', '.', './'],
                    'reason' => 'R.',
                ],
            ],
            [
                $at . '[0].paths holds "/tmp/docs' . self::OUTSIDE,
                $at . '[0].paths holds "../docs' . self::OUTSIDE,
                $at . '[0].paths holds "docs/../src' . self::OUTSIDE,
                $at . '[0].paths holds "lib", which matches nothing.',
                $at . '[0].paths holds "resources/*.php", which matches nothing.',
                $at . '[0].paths holds "d*/*.txt", which matches nothing.',
                $at . '[0].paths holds ".", which is the whole project: name the files or directories in it that hold'
                . ' no code to check.',
                $at . '[0].paths holds "./", which is the whole project: name the files or directories in it that hold'
                . ' no code to check.',
            ],
        ];

        yield 'a ? or [ standing for itself, matching nothing' => [
            [['paths' => ['docs/a?.php', 'docs/[a]b.php'], 'reason' => 'R.']],
            [
                $at . '[0].paths holds "docs/a?.php", which matches nothing.',
                $at . '[0].paths holds "docs/[a]b.php", which matches nothing.',
            ],
        ];

        yield 'paths that are a layout directory' => [
            [['paths' => ['src', './tests/', 'bin', 'public/', 'docs', 's*', 'p*'], 'reason' => 'R.']],
            [
                $at . '[0].paths holds "src", which covers all of src' . $inside,
                $at . '[0].paths holds "./tests/", which covers all of tests' . $inside,
                $at . '[0].paths holds "bin", which covers all of bin' . $inside,
                $at . '[0].paths holds "public/", which covers all of public' . $inside,
                $at . '[0].paths holds "s*", which covers all of src' . $inside,
                $at . '[0].paths holds "p*", which covers all of public' . $inside,
            ],
        ];

        yield 'patterns matching everything inside a layout directory' => [
            [['paths' => ['src/*', 'tests/*', 'public/*.php'], 'reason' => 'R.']],
            [
                $at . '[0].paths holds "src/*", which covers all of src' . $inside,
                $at . '[0].paths holds "tests/*", which covers all of tests' . $inside,
                $at . '[0].paths holds "public/*.php", which covers all of public' . $inside,
            ],
        ];

        yield 'a pattern covering every layout directory, one problem each' => [
            [['paths' => ['*'], 'reason' => 'R.']],
            [
                $at . '[0].paths holds "*", which covers all of bin' . $inside,
                $at . '[0].paths holds "*", which covers all of public' . $inside,
                $at . '[0].paths holds "*", which covers all of src' . $inside,
                $at . '[0].paths holds "*", which covers all of tests' . $inside,
            ],
        ];
    }

    /**
     * Paths every tool leaves alone, and what PHPStan excludes for them.
     *
     * @return iterable<string, array{mixed, list<string>}>
     */
    public static function provideSharedExclusions(): iterable
    {
        yield 'none' => [null, []];

        yield 'an empty list' => [[], []];

        yield 'a directory, a file and a pattern, across entries' => [
            [
                ['paths' => ['./docs/', 'tests/Fixture/C.php'], 'reason' => 'Examples and fixtures.'],
                ['paths' => ['resources/stubs/*.php'], 'reason' => 'Stubs.'],
            ],
            ['docs', 'tests/Fixture/C.php', 'resources/stubs/symfony.php', 'resources/stubs/twig.php'],
        ];

        yield 'a pattern matching directories within one segment' => [
            [['paths' => ['resources/*'], 'reason' => 'R.']],
            ['resources/migrations', 'resources/phpstan', 'resources/stubs'],
        ];

        yield 'patterns matching part of a layout directory, a dotfile left out' => [
            [['paths' => ['src/*.php', 'bin/*'], 'reason' => 'R.']],
            ['src/A.php', 'bin/console'],
        ];

        yield 'names holding *, ? and [, standing for themselves, bracketed for PHPStan' => [
            [['paths' => ['docs/a[b].php', 'docs/x?y', 'docs/st*r.php', 'docs/c]d.php'], 'reason' => 'R.']],
            ['docs/a[[]b].php', 'docs/x[?]y/*', 'docs/st[*]r.php', 'docs/c]d.php'],
        ];
    }

    /**
     * Settings, and what they make.
     *
     * @return iterable<string, array{mixed, array<string, mixed>}>
     */
    public static function provideValidSettings(): iterable
    {
        $empty = [
            'paths' => [],
            'excludePaths' => [],
            'ignoreErrors' => [],
            'stubFiles' => [],
            'includes' => [],
            'rules' => [],
            'services' => [],
        ];

        yield 'none' => [null, $empty];

        yield 'empty' => [[], $empty];

        yield 'every setting' => [
            [
                'paths' => ['bin', './resources/migrations/', 'srcs'],
                'excludePaths' => [
                    self::EXCLUSION,
                    ['paths' => ['src/Legacy/*', 'resources/migrations/V1.php'], 'reason' => 'R.'],
                ],
                'ignoreErrors' => [
                    self::IGNORE,
                    ['message' => '#^Call to#', 'paths' => ['src/A.php', 'tests'], 'reason' => 'R.'],
                ],
                'stubFiles' => ['resources/stubs/symfony.php', 'resources/stubs/twig.php'],
                'includes' => ['vendor/bluenostrum/framework/extension.neon', 'extension.neon'],
                'rules' => ['App\\Rule\\A', 'App\\Rule\\B'],
                'services' => [
                    ['class' => 'App\\Rule\\C'],
                    ['class' => 'App\\Rule\\D', 'arguments' => ['patterns' => ['#^App#'], 'strict' => true]],
                ],
            ],
            [
                'paths' => ['bin', 'resources/migrations', 'srcs'],
                'excludePaths' => ['tests/Fixture', 'src/Legacy/*', 'resources/migrations/V1.php'],
                'ignoreErrors' => [
                    ['identifier' => 'missingType.checkedException', 'paths' => ['tests/*']],
                    ['message' => '#^Call to#', 'paths' => ['src/A.php', 'tests']],
                ],
                'stubFiles' => ['resources/stubs/symfony.php', 'resources/stubs/twig.php'],
                'includes' => ['vendor/bluenostrum/framework/extension.neon', 'extension.neon'],
                'rules' => ['App\\Rule\\A', 'App\\Rule\\B'],
                'services' => [
                    ['class' => 'App\\Rule\\C'],
                    ['class' => 'App\\Rule\\D', 'arguments' => ['patterns' => ['#^App#'], 'strict' => true]],
                ],
            ],
        ];
    }

    /** @return iterable<string, array{mixed, non-empty-list<string>}> */
    public static function provideWeakenedSettings(): iterable
    {
        yield 'settings that are no object' => ['max', [self::AT . ' must be an object of ' . self::KEYS . '.']];

        yield 'settings that are a list' => [['src'], [self::AT . ' must be an object of ' . self::KEYS . '.']];

        yield 'an unknown setting' => [
            ['level' => 5],
            [self::AT . '.level is no setting: the settings are ' . self::KEYS . '.'],
        ];

        yield 'an unknown setting after a known one' => [
            ['rules' => ['App\\Rule\\A'], 'level' => 5],
            [self::AT . '.level is no setting: the settings are ' . self::KEYS . '.'],
        ];

        $items = ['paths' => 'path', 'stubFiles' => 'file', 'includes' => 'extension', 'rules' => 'rule'];

        foreach ($items as $key => $item) {
            yield $key . ' that are no list' => [
                [$key => 'src'],
                [self::AT . '.' . $key . ' must list at least one ' . $item . '.'],
            ];

            yield $key . ' that are empty' => [
                [$key => []],
                [self::AT . '.' . $key . ' must list at least one ' . $item . '.'],
            ];
        }

        yield 'rules with a blank name' => [['rules' => [' ']], [self::AT . '.rules must hold class names only.']];

        yield 'rules with a number' => [['rules' => [1]], [self::AT . '.rules must hold class names only.']];

        yield 'paths with a number' => [['paths' => [1]], [self::AT . '.paths must hold paths only.']];

        foreach (['../shared', '/tmp/src', '.', 'src/..'] as $path) {
            yield 'the path ' . $path => [
                ['paths' => [$path], 'stubFiles' => [$path], 'includes' => [$path]],
                [
                    self::AT . '.paths holds "' . $path . self::OUTSIDE,
                    self::AT . '.stubFiles holds "' . $path . self::OUTSIDE,
                    self::AT . '.includes holds "' . $path . self::OUTSIDE,
                ],
            ];
        }

        yield 'a missing path, stub file and extension' => [
            [
                'paths' => ['lib'],
                'stubFiles' => ['resources/stubs/doctrine.php'],
                'includes' => ['vendor/bluenostrum/other/extension.neon'],
            ],
            [
                self::AT . '.paths holds "lib", which does not exist.',
                self::AT . '.stubFiles holds "resources/stubs/doctrine.php", which does not exist.',
                self::AT . '.includes holds "vendor/bluenostrum/other/extension.neon", which does not exist.',
            ],
        ];

        yield 'a path, stub file and extension each refused after another' => [
            [
                'paths' => ['/tmp/src', 'lib', 'src'],
                'stubFiles' => ['/tmp/src', 'resources/stubs/doctrine.php', '/tmp/lib'],
                'includes' => [
                    '/tmp/src',
                    'vendor/bluenostrum/other/extension.neon',
                    'vendor/acme/tool/extension.neon',
                ],
            ],
            [
                self::AT . '.paths holds "/tmp/src' . self::OUTSIDE,
                self::AT . '.paths holds "lib", which does not exist.',
                self::AT . '.paths holds "src", which PHPStan analyses already: remove it.',
                self::AT . '.stubFiles holds "/tmp/src' . self::OUTSIDE,
                self::AT . '.stubFiles holds "resources/stubs/doctrine.php", which does not exist.',
                self::AT . '.stubFiles holds "/tmp/lib' . self::OUTSIDE,
                self::AT . '.includes holds "/tmp/src' . self::OUTSIDE,
                self::AT . '.includes holds "vendor/bluenostrum/other/extension.neon", which does not exist.',
                self::AT . '.includes holds "vendor/acme/tool/extension.neon' . self::NO_EXTENSION,
            ],
        ];

        yield 'paths analysed already' => [
            ['paths' => ['src', 'tests/Fixture', 'bin', 'bin/']],
            [
                self::AT . '.paths holds "src", which PHPStan analyses already: remove it.',
                self::AT . '.paths holds "tests/Fixture", which PHPStan analyses already: remove it.',
                self::AT . '.paths holds "bin/", which PHPStan analyses already: remove it.',
            ],
        ];

        yield 'extensions outside the bluenostrum packages' => [
            ['includes' => ['vendor/acme/tool/extension.neon', 'resources/phpstan/local.neon', 'src/A.php']],
            [
                self::AT . '.includes holds "vendor/acme/tool/extension.neon' . self::NO_EXTENSION,
                self::AT . '.includes holds "resources/phpstan/local.neon' . self::NO_EXTENSION,
                self::AT . '.includes holds "src/A.php' . self::NO_EXTENSION,
            ],
        ];

        yield 'excludePaths that are no list' => [
            ['excludePaths' => self::EXCLUSION],
            [self::AT . '.excludePaths must be a list.'],
        ];

        yield 'ignoreErrors and services that are no list' => [
            ['ignoreErrors' => self::IGNORE, 'services' => 'App\\Rule\\C'],
            [self::AT . '.ignoreErrors must be a list.', self::AT . '.services must be a list.'],
        ];

        yield 'an exclusion that is no object' => [
            ['excludePaths' => ['tests/Fixture', []]],
            [
                self::AT . '.excludePaths[0] must be an object of paths and reason.',
                self::AT . '.excludePaths[1] must be an object of paths and reason.',
            ],
        ];

        yield 'an exclusion with an unknown field, no paths and no reason' => [
            ['excludePaths' => [['path' => 'tests/Fixture']]],
            [
                self::AT . '.excludePaths[0].path is no setting: an entry holds paths and reason.',
                self::AT . '.excludePaths[0].paths must list at least one path.',
                self::AT . '.excludePaths[0].reason must say why PHPStan cannot analyse the code there: no exclusion'
                . ' goes without one.',
            ],
        ];

        foreach (['src' => 'src', './tests/' => 'tests', 'bin' => 'bin'] as $path => $covered) {
            yield 'an exclusion covering ' . $path => [
                ['paths' => ['bin'], 'excludePaths' => [['paths' => [$path], 'reason' => 'R.']]],
                [
                    self::AT . '.excludePaths[0].paths holds "' . $path . '", which covers all of ' . $covered
                    . '/: name the files or directories inside it that need the exclusion.',
                ],
            ];
        }

        yield 'an exclusion whose pattern starts at all of src' => [
            ['excludePaths' => [['paths' => ['src/*/B.php'], 'reason' => 'R.']]],
            [
                self::AT . '.excludePaths[0].paths holds "src/*/B.php", whose pattern starts at all of src/: start it'
                . ' inside a directory of src/, such as src/Legacy/*.',
            ],
        ];

        yield 'exclusions outside the project and the analysed paths, missing, and matching the whole project' => [
            [
                'excludePaths' => [
                    ['paths' => ['/tmp/src', 'docs/example.php', 'tes', 'src/Missing', '*Probe.php'], 'reason' => 'R.'],
                ],
            ],
            [
                self::AT . '.excludePaths[0].paths holds "/tmp/src' . self::OUTSIDE,
                self::AT . '.excludePaths[0].paths holds "docs/example.php", which lies in no path PHPStan analyses'
                . ' (src, tests): name one inside them.',
                self::AT . '.excludePaths[0].paths holds "tes", which lies in no path PHPStan analyses'
                . ' (src, tests): name one inside them.',
                self::AT . '.excludePaths[0].paths holds "src/Missing", which does not exist.',
                self::AT . '.excludePaths[0].paths holds "*Probe.php", which matches the whole project: start the'
                . ' pattern inside a path PHPStan analyses, such as tests/Fixture/*.',
            ],
        ];

        yield 'an ignore that is no object' => [
            ['ignoreErrors' => ['bluenostrum.isNull.forbidden', []]],
            [
                self::AT . '.ignoreErrors[0] must be an object of identifier, message, paths and reason.',
                self::AT . '.ignoreErrors[1] must be an object of identifier, message, paths and reason.',
            ],
        ];

        yield 'an ignore without an identifier or a message, or with both, and one without paths' => [
            [
                'ignoreErrors' => [
                    ['paths' => ['src/A.php'], 'reason' => 'R.'],
                    ['identifier' => 'a', 'message' => '#b#', 'paths' => ['src/A.php'], 'reason' => 'R.'],
                    ['identifier' => '', 'paths' => ['src/A.php'], 'reason' => 'R.'],
                    ['identifier' => ' ', 'paths' => ['src/A.php'], 'reason' => 'R.'],
                    ['identifier' => 'a', 'reason' => 'R.'],
                ],
            ],
            [
                self::AT . '.ignoreErrors[0] must name an identifier or a message, one of the two.',
                self::AT . '.ignoreErrors[1] must name an identifier or a message, one of the two.',
                self::AT . '.ignoreErrors[2] must name an identifier or a message, one of the two.',
                self::AT . '.ignoreErrors[3] must name an identifier or a message, one of the two.',
                self::AT . '.ignoreErrors[4].paths must list at least one path.',
            ],
        ];

        yield 'an exclusion and an ignore with a blank reason' => [
            [
                'excludePaths' => [['paths' => ['tests/Fixture'], 'reason' => ' ']],
                'ignoreErrors' => [['identifier' => 'a', 'paths' => ['src/A.php'], 'reason' => "\n"]],
            ],
            [
                self::AT . '.excludePaths[0].reason must say why PHPStan cannot analyse the code there: no exclusion'
                . ' goes without one.',
                self::AT . '.ignoreErrors[0].reason must say why the error cannot be fixed there: no ignore goes'
                . ' without one.',
            ],
        ];

        yield 'an ignore covering all of src, by path and by pattern, and one with no reason' => [
            [
                'ignoreErrors' => [
                    ['identifier' => 'a', 'paths' => ['src', 'src/*', 'tests'], 'reason' => 'R.'],
                    ['identifier' => 'a', 'paths' => ['src/A.php']],
                ],
            ],
            [
                self::AT . '.ignoreErrors[0].paths holds "src", which covers all of src/: name the files or'
                . ' directories inside it that need the ignore.',
                self::AT . '.ignoreErrors[0].paths holds "src/*", whose pattern starts at all of src/: start it'
                . ' inside a directory of src/, such as src/Legacy/*.',
                self::AT . '.ignoreErrors[1].reason must say why the error cannot be fixed there: no ignore goes'
                . ' without one.',
            ],
        ];

        yield 'a service that is no object, without a class or with a blank one, with list arguments or a tag' => [
            [
                'services' => [
                    'App\\Rule\\C',
                    ['arguments' => []],
                    ['class' => ' '],
                    ['class' => 'App\\Rule\\C', 'arguments' => ['a']],
                    ['class' => 'App\\Rule\\C', 'tags' => ['phpstan.rules.rule']],
                ],
            ],
            [
                self::AT . '.services[0] must be an object of class and arguments.',
                self::AT . ".services[1].class must name the rule's class.",
                self::AT . ".services[2].class must name the rule's class.",
                self::AT . '.services[3].arguments must be an object of named arguments.',
                self::AT . '.services[4].tags is no setting: an entry holds class and arguments.',
            ],
        ];
    }

    #[TestDox('An include an installed bluenostrum package declares already is refused, naming the package')]
    public function testRefusesAnIncludeAPackageDeclares(): void
    {
        $directory = new TemporaryProject();

        $project = $this->project($directory, [
            'includes' => [
                'vendor/acme/tool/extension.neon',
                './vendor/bluenostrum/framework/extension.neon',
                'vendor/bluenostrum/other/extension.neon',
            ],
        ]);

        $directory->installed([
            ['name' => 'bluenostrum/framework', 'extra' => ['phpstan' => ['includes' => ['extension.neon']]]],
        ]);

        $this->assertRefused($project, [
            self::AT . '.includes holds "vendor/acme/tool/extension.neon' . self::NO_EXTENSION,
            self::AT . '.includes holds "./vendor/bluenostrum/framework/extension.neon", which bluenostrum/framework'
            . ' declares under extra.phpstan.includes and composer phpstan includes on its own: remove it.',
            self::AT . '.includes holds "vendor/bluenostrum/other/extension.neon", which does not exist.',
        ]);
    }

    /** @param non-empty-list<string> $problems */
    #[DataProvider('provideRefusedSharedExclusions')]
    #[TestDox('Paths every tool leaves alone are refused with every problem: $_dataName')]
    public function testRefusesSharedExclusions(mixed $exclude, array $problems): void
    {
        $directory = new TemporaryProject();

        $this->assertRefused($this->project($directory, null, $exclude), $problems);
    }

    #[TestDox('The problems of the shared exclusions follow those of the settings')]
    public function testRefusesSharedExclusionsAfterTheSettings(): void
    {
        $directory = new TemporaryProject();

        $this->assertRefused($this->project($directory, ['services' => 'x'], 'docs'), [
            self::AT . '.services must be a list.',
            'extra.bluenostrum.exclude must be a list of exclusions, each an object of paths and reason.',
        ]);
    }

    /** @param non-empty-list<string> $problems */
    #[DataProvider('provideWeakenedSettings')]
    #[TestDox('Settings that weaken the configuration are refused with every problem: $_dataName')]
    public function testRefusesWeakenedSettings(mixed $settings, array $problems): void
    {
        $directory = new TemporaryProject();

        $this->assertRefused($this->project($directory, $settings), $problems);
    }

    /** @param array<string, mixed> $expected */
    #[DataProvider('provideValidSettings')]
    #[TestDox('Scoped additions with a reason are taken: $_dataName')]
    public function testTakesScopedAdditions(mixed $settings, array $expected): void
    {
        $directory = new TemporaryProject();

        $parsed = Settings::of($this->project($directory, $settings));

        Assert::assertSame($expected, [
            'paths' => $parsed->paths,
            'excludePaths' => $parsed->excludePaths,
            'ignoreErrors' => $parsed->ignoreErrors,
            'stubFiles' => $parsed->stubFiles,
            'includes' => $parsed->includes,
            'rules' => $parsed->rules,
            'services' => $parsed->services,
        ]);
    }

    /** @param list<string> $expected */
    #[DataProvider('provideSharedExclusions')]
    #[TestDox('Paths every tool leaves alone join the exclusions, expanded: $_dataName')]
    public function testTakesSharedExclusions(mixed $exclude, array $expected): void
    {
        $directory = new TemporaryProject();

        $parsed = Settings::of($this->project($directory, ['excludePaths' => [self::EXCLUSION]], $exclude));

        Assert::assertSame(['tests/Fixture', ...$expected], $parsed->excludePaths);
    }

    #[TestDox('An empty layout directory is not covered by a path outside it')]
    public function testTakesSharedExclusionsBesideAnEmptyLayoutDirectory(): void
    {
        $directory = new TemporaryProject();

        $directory->composer(['extra' => ['bluenostrum' => ['exclude' => [['paths' => ['docs'], 'reason' => 'R.']]]]]);

        $directory->write('docs/A.php');

        mkdir($directory->root . '/public');

        Assert::assertSame(['docs'], Settings::of(Project::at($directory->root))->excludePaths);
    }

    #[TestDox('A root holding *, ? and [ stands for itself')]
    public function testTakesSharedExclusionsUnderARootHoldingWildcards(): void
    {
        $directory = new TemporaryProject();

        $root = 'r[o]o?t*';

        $directory->write(
            $root . '/composer.json',
            '{"extra": {"bluenostrum": {"exclude": [{"paths": ["docs"], "reason": "R."}]}}}',
        );

        $directory->write($root . '/docs/A.php');

        Assert::assertSame(['docs'], Settings::of(Project::at($directory->root . '/' . $root))->excludePaths);
    }
}
