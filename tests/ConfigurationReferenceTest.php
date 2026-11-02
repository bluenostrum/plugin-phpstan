<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\ConfigurationReference;
use Nette\Neon\Neon;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

use function array_is_list;
use function array_keys;
use function in_array;
use function is_array;
use function ksort;
use function sort;

/**
 * Checks the generated ConfigurationReference against extension.neon, the quick half of what composer
 * reference checks in full: a changed extension.neon fails here until the reference is
 * regenerated with bin/generate-configuration-reference.
 */
#[CoversClass(ConfigurationReference::class)]
final class ConfigurationReferenceTest extends TestCase
{
    private const string EXTENSION = __DIR__ . '/../extension.neon';

    // Set by extension.neon but bound to the project, not to the reference.
    private const array UNLOCKED = ['paths', 'tmpDir'];

    private const string REGENERATE = 'Run bin/generate-configuration-reference after changing extension.neon.';

    /** @return array<array-key, mixed> */
    private function arrayAt(mixed $value, int|string $key): array
    {
        Assert::assertIsArray($value);
        Assert::assertArrayHasKey($key, $value);
        Assert::assertIsArray($value[$key]);

        return $value[$key];
    }

    /**
     * The scalar parameters by dotted name, those bound to the project left out.
     *
     * @param array<array-key, mixed> $parameters
     *
     * @return array<array-key, mixed>
     */
    private function flatten(array $parameters, string $prefix = ''): array
    {
        $flat = [];

        foreach (array_keys($parameters) as $name) {
            if ($prefix === '' && in_array($name, self::UNLOCKED, true)) {
                continue;
            }

            if (is_array($parameters[$name]) && ! array_is_list($parameters[$name])) {
                $flat = [...$flat, ...$this->flatten($parameters[$name], $prefix . $name . '.')];

                continue;
            }

            $flat[$prefix . $name] = $parameters[$name];
        }

        return $flat;
    }

    /** The reference's value of the parameter, or a marker when it has none. */
    private function held(string $name): bool|int|string
    {
        return ConfigurationReference::PARAMETERS[$name] ?? 'not in the reference';
    }

    /** How many times the reference runs the rule. */
    private function instances(string $rule): int
    {
        return ConfigurationReference::RULES[$rule] ?? 0;
    }

    /** @param array<array-key, mixed> $values */
    private function stringAt(array $values, int|string $key): string
    {
        Assert::assertArrayHasKey($key, $values);
        Assert::assertIsString($values[$key]);

        return $values[$key];
    }

    #[TestDox('The reference holds every parameter extension.neon sets, with its value')]
    public function testTheReferenceHoldsTheParametersExtensionNeonSets(): void
    {
        $set = $this->flatten($this->arrayAt(Neon::decodeFile(self::EXTENSION), 'parameters'));
        ksort($set);

        $held = [];

        foreach (array_keys($set) as $name) {
            $held[$name] = $this->held((string) $name);
        }

        Assert::assertSame($set, $held, self::REGENERATE);
    }

    #[TestDox('The reference runs every rule extension.neon registers, as many times')]
    public function testTheReferenceRunsTheRulesExtensionNeonRegisters(): void
    {
        $registered = [];
        $services   = $this->arrayAt(Neon::decodeFile(self::EXTENSION), 'services');

        foreach (array_keys($services) as $index) {
            $service = $this->arrayAt($services, $index);

            if (! in_array('phpstan.rules.rule', $this->arrayAt($service, 'tags'), true)) {
                continue;
            }

            $class              = $this->stringAt($service, 'class');
            $registered[$class] = ($registered[$class] ?? 0) + 1;
        }

        $rules = $this->arrayAt(Neon::decodeFile(self::EXTENSION), 'rules');

        foreach (array_keys($rules) as $index) {
            $rule              = $this->stringAt($rules, $index);
            $registered[$rule] = ($registered[$rule] ?? 0) + 1;
        }

        $missing = [];

        foreach ($registered as $rule => $instances) {
            if ($this->instances($rule) >= $instances) {
                continue;
            }

            $missing[] = $rule;
        }

        sort($missing);

        Assert::assertSame([], $missing, self::REGENERATE);
    }
}
