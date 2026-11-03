<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan;

use function array_any;
use function array_is_list;
use function array_keys;
use function array_pop;
use function explode;
use function file_exists;
use function implode;
use function in_array;
use function is_array;
use function is_file;
use function is_string;
use function sprintf;
use function str_ends_with;
use function str_starts_with;
use function strpbrk;
use function trim;

/**
 * The project's settings under extra.bluenostrum.phpstan, refused with every problem at once when
 * one would weaken the shared configuration: paths to analyse besides src/ and tests/, exclusions
 * and ignores scoped to paths inside the analysed ones with a reason, stub files, the extensions
 * of bluenostrum packages to include, and rules and rule services to add. Nothing a setting can
 * say switches a shared rule or check off.
 *
 * @internal Not part of the package's API; the phpstan command is.
 */
final class Settings
{
    public const string KEY = 'phpstan';

    private const string AT = 'extra.bluenostrum.' . self::KEY;

    private const array KEYS = ['paths', 'excludePaths', 'ignoreErrors', 'stubFiles', 'includes', 'rules', 'services'];

    private const string KEY_LIST = 'paths, excludePaths, ignoreErrors, stubFiles, includes, rules and services';

    /** What the shared configuration analyses in every project. */
    private const array ANALYSED = ['src', 'tests'];

    /** Where the extensions a project may include live: a bluenostrum package, or the project's own. */
    private const string VENDOR = 'vendor/bluenostrum/';

    private const string OWN_EXTENSION = 'extension.neon';

    /** @var list<string> */
    private array $problems = [];

    /** @var list<string> the analysed paths, relative to the root */
    private array $analysed = self::ANALYSED;

    /**
     * @param list<string>                             $paths        analysed besides src and tests
     * @param list<string>                             $excludePaths
     * @param list<array<string, string|list<string>>> $ignoreErrors each an identifier or message with its paths
     * @param list<string>                             $stubFiles
     * @param list<string>                             $includes
     * @param list<string>                             $rules
     * @param list<array<string, mixed>>               $services     each a class with its arguments
     */
    public function __construct(
        public readonly array $paths,
        public readonly array $excludePaths,
        public readonly array $ignoreErrors,
        public readonly array $stubFiles,
        public readonly array $includes,
        public readonly array $rules,
        public readonly array $services,
        private readonly Project $project,
    ) {
    }

    /**
     * The arguments of a service, a map; null, with a problem, when they are anything else.
     *
     * @return array<mixed>|null
     */
    private function arguments(string $at, mixed $value): array|null
    {
        if ($value === null) {
            return [];
        }

        if (is_array($value) && ($value === [] || ! array_is_list($value))) {
            return $value;
        }

        $this->problems[] = sprintf('%s.arguments must be an object of named arguments.', $at);

        return null;
    }

    /**
     * The analysed path $relative covers whole, itself or one below it, relative to the root; null
     * when it covers none.
     */
    private function covered(string $relative): string|null
    {
        foreach ($this->analysed as $analysed) {
            if (str_starts_with($analysed . '/', $relative . '/')) {
                return $analysed;
            }
        }

        return null;
    }

    /**
     * One entry of a list of objects, with its allowed fields checked; null when it is no object.
     *
     * @param list<string> $fields
     *
     * @return array<mixed>|null
     */
    private function entry(string $at, mixed $entry, array $fields): array|null
    {
        if (! is_array($entry) || array_is_list($entry)) {
            $this->problems[] = sprintf('%s must be an object of %s.', $at, $this->named($fields));

            return null;
        }

        foreach (array_keys($entry) as $field) {
            if (in_array($field, $fields, true)) {
                continue;
            }

            $this->problems[] = sprintf('%s.%s is no setting: an entry holds %s.', $at, $field, $this->named($fields));
        }

        return $entry;
    }

    /**
     * The paths of one exclusion, after checking each names something strictly inside an analysed
     * path that exists.
     *
     * @return list<string>
     */
    private function excludePaths(string $at, mixed $value): array
    {
        $paths = [];

        foreach ($this->strings($at, 'paths', $value, 'path', required: true) as $path) {
            $problem = $this->scopeProblem($at, $path, 'exclusion', null);

            if ($problem !== null) {
                $this->problems[] = $problem;

                continue;
            }

            $paths[] = (string) Project::relative($path);
        }

        return $paths;
    }

    /**
     * The exclusions, each a reason and the paths it covers.
     *
     * @return list<string>
     */
    private function exclusions(mixed $value): array
    {
        $paths = [];

        $entries = $this->list('excludePaths', $value);

        foreach (array_keys($entries) as $index) {
            $at = sprintf('%s.excludePaths[%d]', self::AT, $index);

            $entry = $this->entry($at, $entries[$index], ['paths', 'reason']);

            if ($entry === null) {
                continue;
            }

            $paths = [...$paths, ...$this->excludePaths($at, $entry['paths'] ?? null)];

            $this->reason($at, $entry['reason'] ?? null, 'PHPStan cannot analyse the code there', 'exclusion');
        }

        return $paths;
    }

    /**
     * The paths of one ignore: inside an analysed path, never covering all of src/.
     *
     * @return list<string>
     */
    private function ignoredPaths(string $at, mixed $value): array
    {
        $paths = [];

        foreach ($this->strings($at, 'paths', $value, 'path', required: true) as $path) {
            $problem = $this->scopeProblem($at, $path, 'ignore', 'src');

            if ($problem !== null) {
                $this->problems[] = $problem;

                continue;
            }

            $paths[] = (string) Project::relative($path);
        }

        return $paths;
    }

    /**
     * The ignores, each an identifier or a message scoped to paths, as ignoreErrors takes them.
     *
     * @return list<array<string, string|list<string>>>
     */
    private function ignores(mixed $value): array
    {
        $ignores = [];

        $entries = $this->list('ignoreErrors', $value);

        foreach (array_keys($entries) as $index) {
            $at = sprintf('%s.ignoreErrors[%d]', self::AT, $index);

            $entry = $this->entry($at, $entries[$index], ['identifier', 'message', 'paths', 'reason']);

            if ($entry === null) {
                continue;
            }

            $subject = $this->subject($at, $entry);

            $paths = $this->ignoredPaths($at, $entry['paths'] ?? null);

            $this->reason($at, $entry['reason'] ?? null, 'the error cannot be fixed there', 'ignore');

            if ($subject === null || $paths === []) {
                continue;
            }

            $ignores[] = [...$subject, 'paths' => $paths];
        }

        return $ignores;
    }

    /**
     * The extensions to include: .neon files under vendor/bluenostrum/, or the project's own
     * extension.neon at the root, which it ships to its consumers.
     *
     * @return list<string>
     */
    private function includes(mixed $value): array
    {
        $includes = [];

        foreach ($this->strings(self::AT, 'includes', $value, 'extension') as $path) {
            $relative = Project::relative($path);

            if ($relative === null || $relative === '') {
                $this->problems[] = $this->outside(self::AT . '.includes', $path);

                continue;
            }

            if (! str_ends_with($relative, '.neon') || ! $this->isExtension($relative)) {
                $this->problems[] = sprintf(
                    '%s.includes holds "%s", which is no extension of a bluenostrum package: include a .neon file'
                    . " under vendor/bluenostrum/, or the project's own extension.neon at the root.",
                    self::AT,
                    $path,
                );

                continue;
            }

            if (! is_file($this->project->root . '/' . $relative)) {
                $this->problems[] = sprintf('%s.includes holds "%s", which does not exist.', self::AT, $path);

                continue;
            }

            $includes[] = $relative;
        }

        return $includes;
    }

    /** Whether $relative lies strictly inside an analysed path. */
    private function inside(string $relative): bool
    {
        return array_any(
            $this->analysed,
            static fn (string $analysed): bool => str_starts_with($relative . '/', $analysed . '/'),
        );
    }

    private function isExtension(string $relative): bool
    {
        return $relative === self::OWN_EXTENSION || str_starts_with($relative, self::VENDOR);
    }

    /**
     * The entries of a list setting; none, with a problem, when the setting is no list.
     *
     * @return array<int, mixed>
     */
    private function list(string $key, mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        if (! is_array($value) || ! array_is_list($value)) {
            $this->problems[] = sprintf('%s.%s must be a list.', self::AT, $key);

            return [];
        }

        return $value;
    }

    /** @param list<string> $fields */
    private function named(array $fields): string
    {
        $last = array_pop($fields);

        if ($last === null) {
            return '';
        }

        return $fields === [] ? $last : implode(', ', $fields) . ' and ' . $last;
    }

    /** @throws InvalidSettings */
    public static function of(Project $project): self
    {
        $settings = new self([], [], [], [], [], [], [], $project);

        $parsed = $settings->parse($project->settings());

        if ($settings->problems !== []) {
            throw InvalidSettings::of($project->file(), $settings->problems);
        }

        return $parsed;
    }

    private function outside(string $at, string $path): string
    {
        return sprintf(
            '%s holds "%s", which is no path inside the project: name one relative to the root, without "..".',
            $at,
            $path,
        );
    }

    private function parse(mixed $settings): self
    {
        if ($settings !== null && (! is_array($settings) || ($settings !== [] && array_is_list($settings)))) {
            $this->problems[] = sprintf('%s must be an object of %s.', self::AT, self::KEY_LIST);

            $settings = [];
        }

        $settings = is_array($settings) ? $settings : [];

        foreach (array_keys($settings) as $key) {
            if (in_array($key, self::KEYS, true)) {
                continue;
            }

            $this->problems[] = sprintf('%s.%s is no setting: the settings are %s.', self::AT, $key, self::KEY_LIST);
        }

        $paths = $this->paths($settings['paths'] ?? null);

        $this->analysed = [...self::ANALYSED, ...$paths];

        return new self(
            $paths,
            $this->exclusions($settings['excludePaths'] ?? null),
            $this->ignores($settings['ignoreErrors'] ?? null),
            $this->stubFiles($settings['stubFiles'] ?? null),
            $this->includes($settings['includes'] ?? null),
            $this->strings(self::AT, 'rules', $settings['rules'] ?? null, 'rule', 'class names'),
            $this->services($settings['services'] ?? null),
            $this->project,
        );
    }

    /**
     * The paths analysed besides src/ and tests/: relative, existing, and not analysed already.
     *
     * @return list<string>
     */
    private function paths(mixed $value): array
    {
        $paths = [];

        foreach ($this->strings(self::AT, 'paths', $value, 'path') as $path) {
            $relative = Project::relative($path);

            if ($relative === null || $relative === '') {
                $this->problems[] = $this->outside(self::AT . '.paths', $path);

                continue;
            }

            if (! file_exists($this->project->root . '/' . $relative)) {
                $this->problems[] = sprintf('%s.paths holds "%s", which does not exist.', self::AT, $path);

                continue;
            }

            if ($this->inside($relative) || in_array($relative, $paths, true)) {
                $this->problems[] = sprintf(
                    '%s.paths holds "%s", which PHPStan analyses already: remove it.',
                    self::AT,
                    $path,
                );

                continue;
            }

            $paths[] = $relative;
        }

        return $paths;
    }

    /** The segments of $relative before the first one holding a wildcard; "" when the first does. */
    private function prefix(string $relative): string
    {
        $segments = [];

        foreach (explode('/', $relative) as $segment) {
            if (strpbrk($segment, '*?[') !== false) {
                break;
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    private function reason(string $at, mixed $reason, string $why, string $what): void
    {
        if (is_string($reason) && trim($reason) !== '') {
            return;
        }

        $this->problems[] = sprintf('%s.reason must say why %s: no %s goes without one.', $at, $why, $what);
    }

    /**
     * Why $path is no path to scope $what to: outside the project, matching the whole project,
     * missing, covering an analysed path whole (all of them, or $sacred alone), or inside none;
     * null when it is one.
     */
    private function scopeProblem(string $at, string $path, string $what, string|null $sacred): string|null
    {
        $relative = Project::relative($path);

        if ($relative === null || $relative === '') {
            return $this->outside($at . '.paths', $path);
        }

        $prefix = $this->prefix($relative);

        if ($prefix === '') {
            return sprintf(
                '%s.paths holds "%s", which matches the whole project: '
                . 'start the pattern inside a path PHPStan analyses, such as tests/Fixture/*.',
                $at,
                $path,
            );
        }

        if (! file_exists($this->project->root . '/' . $prefix)) {
            return sprintf('%s.paths holds "%s", which does not exist.', $at, $path);
        }

        $covered = $this->covered($prefix);

        if ($covered !== null && ($sacred === null || $covered === $sacred)) {
            return $prefix === $relative
                ? sprintf(
                    '%s.paths holds "%s", which covers all of %s/: '
                    . 'name the files or directories inside it that need the %s.',
                    $at,
                    $path,
                    $covered,
                    $what,
                )
                : sprintf(
                    '%s.paths holds "%s", whose pattern starts at all of %s/: '
                    . 'start it inside a directory of %s/, such as %s/Legacy/*.',
                    $at,
                    $path,
                    $covered,
                    $covered,
                    $covered,
                );
        }

        if ($covered === null && ! $this->inside($prefix)) {
            return sprintf(
                '%s.paths holds "%s", which lies in no path PHPStan analyses (%s): name one inside them.',
                $at,
                $path,
                implode(', ', $this->analysed),
            );
        }

        return null;
    }

    /**
     * The rule services to add, each a class with its arguments.
     *
     * @return list<array<string, mixed>>
     */
    private function services(mixed $value): array
    {
        $services = [];

        $entries = $this->list('services', $value);

        foreach (array_keys($entries) as $index) {
            $at = sprintf('%s.services[%d]', self::AT, $index);

            $entry = $this->entry($at, $entries[$index], ['class', 'arguments']);

            if ($entry === null) {
                continue;
            }

            $class = $this->text($entry['class'] ?? null);

            if ($class === null) {
                $this->problems[] = sprintf("%s.class must name the rule's class.", $at);

                continue;
            }

            $arguments = $this->arguments($at, $entry['arguments'] ?? null);

            if ($arguments === null) {
                continue;
            }

            $services[] = $arguments === [] ? ['class' => $class] : ['class' => $class, 'arguments' => $arguments];
        }

        return $services;
    }

    /**
     * The non-empty strings a field lists; none when the field is left out and not required, or
     * with a problem when it holds anything else.
     *
     * @return list<string>
     */
    private function strings(
        string $at,
        string $field,
        mixed $value,
        string $item,
        string $items = '',
        bool $required = false,
    ): array {
        if ($value === null && ! $required) {
            return [];
        }

        if (! is_array($value) || ! array_is_list($value) || $value === []) {
            $this->problems[] = sprintf('%s.%s must list at least one %s.', $at, $field, $item);

            return [];
        }

        $strings = [];

        foreach ($value as $entry) {
            if (! is_string($entry) || trim($entry) === '') {
                $plural = $items === '' ? $item . 's' : $items;

                $this->problems[] = sprintf('%s.%s must hold %s only.', $at, $field, $plural);

                return [];
            }

            $strings[] = $entry;
        }

        return $strings;
    }

    /**
     * The stub files: relative, existing files.
     *
     * @return list<string>
     */
    private function stubFiles(mixed $value): array
    {
        $files = [];

        foreach ($this->strings(self::AT, 'stubFiles', $value, 'file') as $file) {
            $relative = Project::relative($file);

            if ($relative === null || $relative === '') {
                $this->problems[] = $this->outside(self::AT . '.stubFiles', $file);

                continue;
            }

            if (! is_file($this->project->root . '/' . $relative)) {
                $this->problems[] = sprintf('%s.stubFiles holds "%s", which does not exist.', self::AT, $file);

                continue;
            }

            $files[] = $relative;
        }

        return $files;
    }

    /**
     * What an ignore is about: its identifier or its message, exactly one of the two, as
     * ignoreErrors takes it; null, with a problem, otherwise.
     *
     * @param array<mixed> $entry
     *
     * @return array<string, string>|null
     */
    private function subject(string $at, array $entry): array|null
    {
        $identifier = $this->text($entry['identifier'] ?? null);

        $message = $this->text($entry['message'] ?? null);

        if (($identifier === null) === ($message === null)) {
            $this->problems[] = sprintf('%s must name an identifier or a message, one of the two.', $at);

            return null;
        }

        return $identifier !== null ? ['identifier' => $identifier] : ['message' => (string) $message];
    }

    /** The value when it is a non-blank string, else null. */
    private function text(mixed $value): string|null
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
