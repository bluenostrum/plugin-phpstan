<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Composer;

use Bluenostrum\PhpStan\Composer\PhpstanCommand;
use Bluenostrum\PhpStan\Tests\TemporaryProject;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

use function dirname;
use function sprintf;
use function str_replace;
use function symlink;

use const PHP_BINARY;

/**
 * Each test lays a project out the way a consumer installs the package, borrowing this
 * repository's vendor/bin and autoloader, and runs the command from its root through
 * tests/Composer/run.php, as "composer phpstan" runs it.
 */
#[CoversClass(PhpstanCommand::class)]
final class PhpstanCommandTest extends TestCase
{
    private const string LEGACY = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Acme;\n\nfinal class A\n{\n"
        . "    public function isNothing(mixed \$value): bool\n    {\n        return is_null(\$value);\n    }\n}\n";

    /** @param list<string> $arguments */
    private function phpstan(TemporaryProject $project, array $arguments = []): Process
    {
        $process = new Process(
            [PHP_BINARY, __DIR__ . '/run.php', 'phpstan', '--no-ansi', ...$arguments],
            $project->root,
            ['COMPOSER' => false, 'XDEBUG_MODE' => 'off'],
        );

        $process->run();

        return $process;
    }

    /**
     * A project with one class is_null() leaves legacy, PHPStan installed as a consumer has it.
     *
     * @param array<string, mixed> $settings extra.bluenostrum.phpstan
     * @param list<mixed>          $exclude  extra.bluenostrum.exclude
     */
    private function project(
        array $settings = [],
        bool $phpstanInstalled = true,
        array $exclude = [],
    ): TemporaryProject {
        $project = new TemporaryProject();

        $project->composer([
            'autoload' => ['psr-4' => ['Acme\\' => 'src/']],
            'extra' => ['bluenostrum' => ['phpstan' => $settings, 'exclude' => $exclude]],
        ]);

        $project->write('src/A.php', self::LEGACY);

        $project->write('tests/.gitkeep', '');

        $project->write('vendor/composer/installed.json', '{"packages": []}');

        $repository = dirname(__DIR__, 2);

        $project->write(
            'vendor/autoload.php',
            sprintf("<?php\n\nreturn require '%s/vendor/autoload.php';\n", $repository),
        );

        if ($phpstanInstalled) {
            symlink($repository . '/vendor/bin', $project->root . '/vendor/bin');
        }

        return $project;
    }

    #[TestDox('exempts test classes from declaring checked exceptions, and no other test code')]
    public function testExemptsTestClassesFromDeclaringCheckedExceptions(): void
    {
        $project = $this->project(['includes' => ['extension.neon']]);

        $project->write(
            'extension.neon',
            "parameters:\n    exceptions:\n        checkedExceptionClasses:\n            - Acme\\Failure\n"
            . "        check:\n            missingCheckedExceptionInThrows: true\n",
        );

        $project->write(
            'src/Failure.php',
            "<?php\n\ndeclare(strict_types=1);\n\nnamespace Acme;\n\nuse RuntimeException;\n\n"
            . "final class Failure extends RuntimeException\n{\n}\n",
        );

        $project->write(
            'src/Thrower.php',
            "<?php\n\ndeclare(strict_types=1);\n\nnamespace Acme;\n\nfinal class Thrower\n{\n"
            . "    /** @throws Failure */\n    public static function fail(): void\n    {\n"
            . "        throw new Failure();\n    }\n}\n",
        );

        foreach (['Helper', 'HelperTest'] as $class) {
            $project->write(
                'tests/' . $class . '.php',
                "<?php\n\ndeclare(strict_types=1);\n\nnamespace Acme\\Tests;\n\nuse Acme\\Thrower;\n\n"
                . 'final class ' . $class . "\n{\n    public function run(): void\n    {\n"
                . "        Thrower::fail();\n    }\n}\n",
            );
        }

        $process = $this->phpstan($project);

        Assert::assertSame(1, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());

        $output = $process->getOutput();

        Assert::assertStringContainsString('Helper::run() throws checked exception', $output);

        Assert::assertStringNotContainsString('HelperTest', $output);
    }

    #[TestDox('leaves out what the shared exclusions match, and nothing beside it sharing its name')]
    public function testLeavesOutTheSharedExclusions(): void
    {
        $project = $this->project(exclude: [['paths' => ['tests/Fixture', 'tests/Odd[1]'], 'reason' => 'R.']]);

        $legacy = [
            'tests/Fixture/Excluded.php',
            'tests/Odd[1]/Excluded.php',
            'tests/FixtureTest.php',
            'tests/Fixtures/Sibling.php',
            'tests/Odd1/Sibling.php',
        ];

        foreach ($legacy as $index => $file) {
            $project->write($file, str_replace('final class A', 'final class A' . $index, self::LEGACY));
        }

        $process = $this->phpstan($project);

        Assert::assertSame(1, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());

        $output = $process->getOutput();

        $reported = ['src/A.php', 'tests/FixtureTest.php', 'tests/Fixtures/Sibling.php', 'tests/Odd1/Sibling.php'];

        foreach ($reported as $file) {
            Assert::assertStringContainsString($file, $output);
        }

        Assert::assertStringNotContainsString('Excluded.php', $output);
    }

    #[TestDox('passes a project whose settings ignore the error for the file, and leaves var/phpstan.neon in place')]
    public function testPassesWhenTheSettingsIgnoreTheError(): void
    {
        $project = $this->project([
            'ignoreErrors' => [
                ['identifier' => 'bluenostrum.isNull.forbidden', 'paths' => ['src/A.php'], 'reason' => 'Kept.'],
            ],
        ]);

        $process = $this->phpstan($project);

        Assert::assertSame(0, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());

        Assert::assertFileExists($project->root . '/var/phpstan.neon');
    }

    #[TestDox('fails without running PHPStan when the settings would weaken the configuration')]
    public function testRefusesWeakenedSettings(): void
    {
        $project = $this->project(['excludePaths' => [['paths' => ['src'], 'reason' => 'All of it.']]]);

        $process = $this->phpstan($project);

        Assert::assertSame(2, $process->getExitCode());

        Assert::assertSame(
            $project->root . "/composer.json weakens the PHPStan configuration:\n"
            . '- extra.bluenostrum.phpstan.excludePaths[0].paths holds "src", which covers all of src/: name the files'
            . " or directories inside it that need the exclusion.\n",
            $process->getErrorOutput(),
        );

        Assert::assertFileDoesNotExist($project->root . '/var/phpstan.neon');
    }

    #[TestDox('reports the errors the shared rules find')]
    public function testReportsTheErrors(): void
    {
        $project = $this->project();

        $process = $this->phpstan($project);

        Assert::assertSame(1, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());

        Assert::assertStringContainsString('is_null()', $process->getOutput());
    }

    #[TestDox('fails naming the missing executable when PHPStan is not installed')]
    public function testRequiresPhpstanInstalled(): void
    {
        $project = $this->project(phpstanInstalled: false);

        $process = $this->phpstan($project);

        Assert::assertSame(1, $process->getExitCode());

        Assert::assertStringContainsString(
            'vendor/bin/phpstan is missing: run composer install.',
            $process->getErrorOutput(),
        );
    }
}
