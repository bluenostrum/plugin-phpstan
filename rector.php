<?php

declare(strict_types=1);

use Bluenostrum\Rector\Preset;
use Rector\CodingStyle\Rector\String_\UseClassKeywordForClassNameResolutionRector;

return Preset::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withRootFiles()
    ->withCache(__DIR__ . '/var/rector')
    ->withSkip([
        __DIR__ . '/data/*',
        // Generated lookup keys are lowercased Class::method strings, not class references.
        UseClassKeywordForClassNameResolutionRector::class => [
            __DIR__ . '/src/BuiltInSensitiveParameters.php',
        ],
    ]);
