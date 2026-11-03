<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests;

use Bluenostrum\PhpStan\InvalidSettings;
use Bluenostrum\PhpStan\Project;
use Bluenostrum\PhpStan\Settings;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

use function implode;

#[CoversClass(Settings::class)]
#[CoversClass(InvalidSettings::class)]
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
     * A project with src/, tests/, bin/ and resources/migrations/, a docs/ directory, a stub file,
     * the framework's extension and its own, whose composer.json holds the settings.
     */
    private function project(TemporaryProject $directory, mixed $settings): Project
    {
        $directory->settings($settings);

        $files = [
            'src/A.php',
            'src/Legacy/B.php',
            'tests/ATest.php',
            'tests/Fixture/C.php',
            'bin/console',
            'resources/migrations/V1.php',
            'resources/stubs/symfony.php',
            'docs/example.php',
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
                'paths' => ['bin', './resources/migrations/'],
                'excludePaths' => [
                    self::EXCLUSION,
                    ['paths' => ['src/Legacy/*', 'resources/migrations/V1.php'], 'reason' => 'R.'],
                ],
                'ignoreErrors' => [
                    self::IGNORE,
                    ['message' => '#^Call to#', 'paths' => ['src/A.php', 'tests'], 'reason' => 'R.'],
                ],
                'stubFiles' => ['resources/stubs/symfony.php'],
                'includes' => ['vendor/bluenostrum/framework/extension.neon', 'extension.neon'],
                'rules' => ['App\\Rule\\A', 'App\\Rule\\B'],
                'services' => [
                    ['class' => 'App\\Rule\\C'],
                    ['class' => 'App\\Rule\\D', 'arguments' => ['patterns' => ['#^App#'], 'strict' => true]],
                ],
            ],
            [
                'paths' => ['bin', 'resources/migrations'],
                'excludePaths' => ['tests/Fixture', 'src/Legacy/*', 'resources/migrations/V1.php'],
                'ignoreErrors' => [
                    ['identifier' => 'missingType.checkedException', 'paths' => ['tests/*']],
                    ['message' => '#^Call to#', 'paths' => ['src/A.php', 'tests']],
                ],
                'stubFiles' => ['resources/stubs/symfony.php'],
                'includes' => ['vendor/bluenostrum/framework/extension.neon', 'extension.neon'],
                'rules' => ['App\\Rule\\A', 'App\\Rule\\B'],
                'services' => [
                    ['class' => 'App\\Rule\\C'],
                    ['class' => 'App\\Rule\\D', 'arguments' => ['patterns' => ['#^App#'], 'strict' => true]],
                ],
            ],
        ];
    }

    /** @return iterable<string, array{mixed, list<string>}> */
    public static function provideWeakenedSettings(): iterable
    {
        yield 'settings that are no object' => ['max', [self::AT . ' must be an object of ' . self::KEYS . '.']];

        yield 'settings that are a list' => [['src'], [self::AT . ' must be an object of ' . self::KEYS . '.']];

        yield 'an unknown setting' => [
            ['level' => 5],
            [self::AT . '.level is no setting: the settings are ' . self::KEYS . '.'],
        ];

        $items = ['paths' => 'path', 'stubFiles' => 'file', 'includes' => 'extension', 'rules' => 'rule'];

        foreach ($items as $key => $item) {
            yield $key . ' that are no list' => [
                [$key => 'src'],
                [self::AT . '.' . $key . ' must list at least one ' . $item . '.'],
            ];
        }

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

        yield 'exclusions outside the analysed paths, missing, and matching the whole project' => [
            ['excludePaths' => [['paths' => ['docs/example.php', 'src/Missing', '*Probe.php'], 'reason' => 'R.']]],
            [
                self::AT . '.excludePaths[0].paths holds "docs/example.php", which lies in no path PHPStan analyses'
                . ' (src, tests): name one inside them.',
                self::AT . '.excludePaths[0].paths holds "src/Missing", which does not exist.',
                self::AT . '.excludePaths[0].paths holds "*Probe.php", which matches the whole project: start the'
                . ' pattern inside a path PHPStan analyses, such as tests/Fixture/*.',
            ],
        ];

        yield 'an ignore without an identifier or a message, or with both' => [
            [
                'ignoreErrors' => [
                    ['paths' => ['src/A.php'], 'reason' => 'R.'],
                    ['identifier' => 'a', 'message' => '#b#', 'paths' => ['src/A.php'], 'reason' => 'R.'],
                    ['identifier' => '', 'paths' => ['src/A.php'], 'reason' => 'R.'],
                ],
            ],
            [
                self::AT . '.ignoreErrors[0] must name an identifier or a message, one of the two.',
                self::AT . '.ignoreErrors[1] must name an identifier or a message, one of the two.',
                self::AT . '.ignoreErrors[2] must name an identifier or a message, one of the two.',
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

        yield 'a service that is no object, without a class, with list arguments and an unknown field' => [
            [
                'services' => [
                    'App\\Rule\\C',
                    ['arguments' => []],
                    ['class' => 'App\\Rule\\C', 'arguments' => ['a']],
                    ['class' => 'App\\Rule\\C', 'tags' => ['phpstan.rules.rule']],
                ],
            ],
            [
                self::AT . '.services[0] must be an object of class and arguments.',
                self::AT . ".services[1].class must name the rule's class.",
                self::AT . '.services[2].arguments must be an object of named arguments.',
                self::AT . '.services[3].tags is no setting: an entry holds class and arguments.',
            ],
        ];
    }

    /** @param list<string> $problems */
    #[DataProvider('provideWeakenedSettings')]
    #[TestDox('Settings that weaken the configuration are refused with every problem: $_dataName')]
    public function testRefusesWeakenedSettings(mixed $settings, array $problems): void
    {
        $directory = new TemporaryProject();

        $project = $this->project($directory, $settings);

        $this->expectExceptionObject(new InvalidSettings(
            $project->file() . " weakens the PHPStan configuration:\n- " . implode("\n- ", $problems),
        ));

        Settings::of($project);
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
}
