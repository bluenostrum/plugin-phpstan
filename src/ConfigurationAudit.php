<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use function array_any;
use function array_diff;
use function array_key_exists;
use function array_keys;
use function array_merge;
use function array_shift;
use function array_slice;
use function array_unique;
use function array_values;
use function class_exists;
use function count;
use function dirname;
use function explode;
use function fnmatch;
use function get_debug_type;
use function get_object_vars;
use function implode;
use function in_array;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_object;
use function is_string;
use function json_encode;
use function ksort;
use function preg_match;
use function rtrim;
use function sprintf;
use function str_contains;
use function str_starts_with;

use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_PRESERVE_ZERO_FRACTION;
use const JSON_UNESCAPED_SLASHES;

/**
 * Compares the configuration a project runs PHPStan with against ConfigurationReference:
 * - every rule of the reference runs, as many times (a lower level, a strict rule switched off or
 *   an extension left out drops rules; more rules are fine); a rule class the running PHPStan or
 *   extension does not have is not missed;
 * - every locked parameter the running PHPStan has keeps its value, or moves to a stricter one: a
 *   higher number, true where true only adds checks, any value where the reference has none;
 * - the lists that only switch checks off add nothing to the reference's;
 * - no ignoreErrors entry lacks a path, counts occurrences as a baseline does, hides itself from
 *   reportUnmatchedIgnoredErrors or covers all of src/; src/ and tests/ are analysed and
 *   excludePaths covers neither. Coverage is decided by matching a probe file inside the
 *   directory the way PHPStan matches paths, so globs and spellings cannot hide it.
 */
final readonly class ConfigurationAudit
{
    /** Parameters, and the parameters below them, a project may set to true when the reference has not. */
    private const array TIGHTENING = [
        'checkMissingOverrideMethodAttribute',
        'checkTooWideParameterOutInProtectedAndPublicMethods',
        'checkTooWideThrowTypesInProtectedAndPublicMethods',
        'doctrine.reportDynamicQueryBuilders',
        'doctrine.reportUnknownTypes',
        'exceptions.check',
        'featureToggles',
        'phpunit.reportMissingDataProviderReturnType',
        'reportAlwaysTrueInLastCondition',
        'reportIgnoresWithoutComments',
        'reportNonIntStringArrayKey',
        'type_perfect',
    ];

    /**
     * The list parameters whose entries only switch checks off, which a project may not add to;
     * the reference's own entries stay allowed. bin/generate-configuration-reference records their values.
     */
    public const array GUARDED_LISTS = [
        'additionalConstructors',
        'dynamicConstantNames',
        'earlyTerminatingFunctionCalls',
        'earlyTerminatingMethodCalls',
        'exceptions.uncheckedExceptionClasses',
        'exceptions.uncheckedExceptionRegexes',
        'propertyAlwaysReadTags',
        'propertyAlwaysWrittenTags',
        'universalObjectCratesClasses',
    ];

    /** The highest PHPStan level, which "max" stands for. */
    private const int MAX_LEVEL = 10;

    private const array LEVELS = ['level', 'usedLevel'];

    /** How many rules, entries or labels a message names before it only counts. */
    private const int NAMED = 3;

    /** A file no project names, inside the directory whose coverage is asked. */
    private const string PROBE = '%s/%s/BluenostrumCoverageProbe/Probe.php';

    private const string MISSING_RULES = '%d of the rules bluenostrum/plugin-phpstan runs do not run here,'
        . ' among them %s: restore the level, the strictRules switches and the extensions'
        . ' the shared configuration includes.';

    private const string OVERRIDE = 'Parameter %s is %s, but bluenostrum/plugin-phpstan runs with %s:'
        . ' remove the override.';

    private const string LIST_ADDITION = 'Parameter %s adds entries that switch checks off (%d, among them %s):'
        . ' remove them.';

    private const string UNSCOPED = 'ignoreErrors entries name no path or paths (%d, among them %s):'
        . ' scope each to the files that need it.';

    private const string COUNTED = 'ignoreErrors entries count occurrences, as a baseline does (%d, among them %s):'
        . ' fix the errors, or scope entries without count to the files that need them.';

    private const string UNREPORTED = 'ignoreErrors entries set reportUnmatched to false (%d, among them %s):'
        . ' drop the setting, so an ignore that no longer matches is reported.';

    private const string IGNORED_ROOT = 'ignoreErrors entries cover all of src/ (%d, among them %s):'
        . ' scope each to the files that need it.';

    /** The ignoreErrors problems, in the order they are reported. */
    private const array ENTRY_PROBLEMS = [self::UNSCOPED, self::COUNTED, self::UNREPORTED, self::IGNORED_ROOT];

    private const string DROPPED_PATH = 'Parameter paths no longer holds %s/,'
        . ' which bluenostrum/plugin-phpstan analyses: add to paths instead of replacing it.';

    private const string EXCLUDED_ROOT = 'Parameter excludePaths covers all of %s/:'
        . ' exclude only the files that need it.';

    /**
     * @param array<string, int>         $rules      every rule class of the reference, with its instances
     * @param array<string, scalar|null> $parameters the locked scalar parameters, by dotted name
     * @param array<string, mixed>       $lists      the reference's value of each guarded list, by dotted name
     */
    public function __construct(
        private array $rules,
        private array $parameters,
        private array $lists,
    ) {
    }

    public static function againstReference(): self
    {
        return new self(
            ConfigurationReference::RULES,
            ConfigurationReference::PARAMETERS,
            ConfigurationReference::LISTS,
        );
    }

    /** @return array<array-key, mixed> */
    private function arrayOf(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * The value at the path of keys, or null when there is none.
     *
     * @param list<string> $path
     */
    private function at(mixed $value, array $path): mixed
    {
        $key = array_shift($path);

        if ($key === null) {
            return $value;
        }

        if (! is_array($value) || ! array_key_exists($key, $value)) {
            return null;
        }

        return $this->at($value[$key], $path);
    }

    /**
     * How many labels there are, and the first few joined.
     *
     * @param array<array-key, string> $labels
     *
     * @return array{int, string}
     */
    private function counted(array $labels): array
    {
        return [count($labels), implode(', ', array_slice($labels, 0, self::NAMED))];
    }

    /**
     * Whether the path or pattern covers every file of the directory, matched as PHPStan matches
     * excludes and ignored paths: fnmatch without flags for a pattern, so * crosses /, and a
     * directory prefix for a plain path.
     */
    private function covers(string $path, string $root, string $directory): bool
    {
        $probe = sprintf(self::PROBE, $root, $directory);

        if (preg_match('/[*?[]/', $path) === 1) {
            return fnmatch($path, $probe);
        }

        return str_starts_with($probe, $path . '/');
    }

    private function describe(mixed $value): string
    {
        if ($value === null || is_bool($value) || is_int($value) || is_float($value) || is_string($value)) {
            $json = json_encode(
                $value,
                JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES,
            );

            return $json === false ? get_debug_type($value) : $json;
        }

        return get_debug_type($value);
    }

    /**
     * The kinds of problem an ignoreErrors entry has, each once, as their message formats.
     *
     * @return list<string>
     */
    private function entryProblems(mixed $entry, string $root): array
    {
        $entry    = $this->arrayOf($entry);
        $paths    = [
            ...$this->paths([$entry['path'] ?? null]),
            ...$this->paths($entry['paths'] ?? null),
        ];
        $problems = [];

        if ($paths === []) {
            $problems[] = self::UNSCOPED;
        }

        if (array_key_exists('count', $entry)) {
            $problems[] = self::COUNTED;
        }

        if (($entry['reportUnmatched'] ?? null) === false) {
            $problems[] = self::UNREPORTED;
        }

        foreach ($paths as $path) {
            if ($this->covers($path, $root, 'src')) {
                $problems[] = self::IGNORED_ROOT;

                break;
            }
        }

        return $problems;
    }

    /**
     * Every excludePaths path, of either kind.
     *
     * @param array<array-key, mixed> $parameters
     *
     * @return list<string>
     */
    private function excludePaths(array $parameters): array
    {
        $excludePaths = $this->arrayOf($parameters['excludePaths'] ?? null);
        $paths        = [];

        foreach (array_keys($excludePaths) as $kind) {
            foreach ($this->paths($excludePaths[$kind]) as $path) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    /**
     * Whether the value has the path of keys.
     *
     * @param list<string> $path
     */
    private function has(mixed $value, array $path): bool
    {
        $key = array_shift($path);

        if ($key === null) {
            return true;
        }

        return is_array($value) && array_key_exists($key, $value) && $this->has($value[$key], $path);
    }

    /**
     * @param array<array-key, mixed> $parameters
     *
     * @return list<string>
     */
    private function ignoreErrorsMessages(array $parameters, string $root): array
    {
        $labels       = [];
        $ignoreErrors = $this->arrayOf($parameters['ignoreErrors'] ?? null);

        foreach (array_keys($ignoreErrors) as $index) {
            foreach ($this->entryProblems($ignoreErrors[$index], $root) as $problem) {
                $labels[$problem][] = $this->label($ignoreErrors[$index]);
            }
        }

        $messages = [];

        foreach (self::ENTRY_PROBLEMS as $format) {
            if (! array_key_exists($format, $labels)) {
                continue;
            }

            $messages[] = $this->summary($format, $labels[$format]);
        }

        return $messages;
    }

    /** Whether the level is the highest one, by name or by number. */
    private function isMaxLevel(mixed $level): bool
    {
        return in_array($level, ['max', self::MAX_LEVEL, (string) self::MAX_LEVEL], true);
    }

    /**
     * The entries of a list parameter, a map's entries with their keys.
     *
     * @return list<string>
     */
    private function items(mixed $value): array
    {
        $value = $this->arrayOf($value);
        $items = [];

        foreach (array_keys($value) as $key) {
            $entries = $this->strings(is_array($value[$key]) ? $value[$key] : [$value[$key]]);

            foreach ($entries as $entry) {
                $items[] = is_string($key) ? $key . ': ' . $entry : $entry;
            }
        }

        return $items;
    }

    /** Whether the running value is the reference one, or stricter. */
    private function keeps(string $name, mixed $actual, bool|float|int|string|null $expected): bool
    {
        if (is_int($actual) && is_int($expected)) {
            return $actual >= $expected;
        }

        if ($actual === $expected || $expected === null) {
            return true;
        }

        if (in_array($name, self::LEVELS, true)) {
            return $this->isMaxLevel($actual) && $this->isMaxLevel($expected);
        }

        return $actual === true && $this->tightens($name);
    }

    /**
     * What an ignoreErrors entry is about: its identifier or message, the first of a list.
     */
    private function label(mixed $entry): string
    {
        if (is_string($entry)) {
            return $entry;
        }

        $entry = $this->arrayOf($entry);

        foreach (['identifier', 'identifiers', 'message', 'messages', 'rawMessage', 'rawMessages'] as $key) {
            $label = $this->strings(is_array($entry[$key] ?? null) ? $entry[$key] : [$entry[$key] ?? null])[0] ?? null;

            if ($label !== null) {
                return $label;
            }
        }

        return 'an unnamed error';
    }

    /**
     * @param array<array-key, mixed> $parameters
     *
     * @return list<string>
     */
    private function listMessages(array $parameters): array
    {
        $messages = [];

        foreach (self::GUARDED_LISTS as $name) {
            $added = array_diff(
                $this->items($this->at($parameters, explode('.', $name))),
                $this->items($this->lists[$name] ?? null),
            );

            if ($added === []) {
                continue;
            }

            [$count, $names] = $this->counted(array_unique($added));
            $messages[]      = sprintf(self::LIST_ADDITION, $name, $count, $names);
        }

        return $messages;
    }

    /**
     * @param array<array-key, mixed> $parameters
     *
     * @return list<string>
     */
    private function parameterMessages(array $parameters): array
    {
        $messages = [];
        $locked   = $this->parameters;
        ksort($locked);

        foreach ($locked as $name => $expected) {
            $path = explode('.', $name);

            if (! $this->has($parameters, $path) || $this->keeps($name, $this->at($parameters, $path), $expected)) {
                continue;
            }

            $messages[] = sprintf(
                self::OVERRIDE,
                $name,
                $this->describe($this->at($parameters, $path)),
                $this->describe($expected),
            );
        }

        return $messages;
    }

    /**
     * @param array<array-key, mixed> $parameters
     *
     * @return list<string>
     */
    private function pathMessages(array $parameters, string $root): array
    {
        $messages = [];
        $paths    = $this->paths($parameters['paths'] ?? null);

        foreach (['src', 'tests'] as $directory) {
            if (in_array(sprintf('%s/%s', $root, $directory), $paths, true)) {
                continue;
            }

            $messages[] = sprintf(self::DROPPED_PATH, $directory);
        }

        $excluded = [];

        foreach ($this->excludePaths($parameters) as $path) {
            foreach (['src', 'tests'] as $directory) {
                if (! $this->covers($path, $root, $directory)) {
                    continue;
                }

                $excluded[$directory] = sprintf(self::EXCLUDED_ROOT, $directory);
            }
        }

        return [...$messages, ...array_values($excluded)];
    }

    /**
     * The paths among the values, the trailing slash dropped: strings, and the objects PHPStan
     * reads an optional path, "path (?)", into.
     *
     * @return list<string>
     */
    private function paths(mixed $values): array
    {
        $values = $this->arrayOf($values);
        $paths  = [];

        foreach (array_keys($values) as $key) {
            $path = is_object($values[$key])
                ? $this->stringOf(get_object_vars($values[$key])['path'] ?? null)
                : $this->stringOf($values[$key]);

            if ($path === '') {
                continue;
            }

            $paths[] = rtrim($path, '/');
        }

        return $paths;
    }

    /**
     * Where the problems are reported: the first configuration file neither inside an archive,
     * as PHPStan's own are, nor in the vendor directory PHPStan is installed in.
     *
     * @param array<array-key, mixed> $parameters the parameters PHPStan runs with
     */
    public function reportedFile(array $parameters): string|null
    {
        $vendor = dirname($this->stringOf($parameters['rootDir'] ?? null), 2) . '/';

        foreach ($this->strings($parameters['allConfigFiles'] ?? null) as $file) {
            if (! str_contains($file, '://') && ! str_starts_with($file, $vendor)) {
                return $file;
            }
        }

        return null;
    }

    /**
     * @param array<array-key, string> $running
     *
     * @return list<string>
     */
    private function ruleMessages(array $running): array
    {
        $counts = [];

        foreach ($running as $rule) {
            $counts[$rule] = ($counts[$rule] ?? 0) + 1;
        }

        $missing = [];
        $total   = 0;

        foreach ($this->rules as $rule => $instances) {
            $deficit = $instances - ($counts[$rule] ?? 0);

            if ($deficit <= 0 || ! class_exists($rule)) {
                continue;
            }

            $missing[] = $rule;
            $total    += $deficit;
        }

        if ($missing === []) {
            return [];
        }

        return [sprintf(self::MISSING_RULES, $total, implode(', ', array_slice($missing, 0, self::NAMED)))];
    }

    private function stringOf(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /**
     * The strings among the values, in order.
     *
     * @return list<string>
     */
    private function strings(mixed $values): array
    {
        $values  = $this->arrayOf($values);
        $strings = [];

        foreach (array_keys($values) as $key) {
            if (! is_string($values[$key])) {
                continue;
            }

            $strings[] = $values[$key];
        }

        return $strings;
    }

    /**
     * A message naming how many and the first few.
     *
     * @param list<string> $labels
     */
    private function summary(string $format, array $labels): string
    {
        [$count, $names] = $this->counted($labels);

        return sprintf($format, $count, $names);
    }

    /** Whether true only adds checks for the parameter. */
    private function tightens(string $name): bool
    {
        return array_any(
            self::TIGHTENING,
            static fn (string $prefix): bool => $name === $prefix || str_starts_with($name, $prefix . '.'),
        );
    }

    /**
     * Every way the running configuration is weaker than the reference, one message each.
     *
     * @param array<array-key, mixed>  $parameters the parameters PHPStan runs with
     * @param array<array-key, string> $rules      the class of every rule PHPStan runs, once per instance
     *
     * @return list<string>
     */
    public function weakenings(array $parameters, array $rules): array
    {
        $root = rtrim($this->stringOf($parameters['currentWorkingDirectory'] ?? null), '/');

        return array_merge(
            $this->ruleMessages($rules),
            $this->parameterMessages($parameters),
            $this->listMessages($parameters),
            $this->ignoreErrorsMessages($parameters, $root),
            $this->pathMessages($parameters, $root),
        );
    }
}
