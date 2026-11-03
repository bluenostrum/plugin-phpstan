<?php

declare(strict_types=1);

use Bluenostrum\Rector\Preset;
use Rector\CodingStyle\Rector\String_\UseClassKeywordForClassNameResolutionRector;

return Preset::for(__DIR__)
    ->withSkip([
        __DIR__ . '/tests/Rule/Fixture/*',
        // Generated lookup keys are lowercased Class::method strings, not class references.
        UseClassKeywordForClassNameResolutionRector::class => [
            __DIR__ . '/src/Rule/BuiltInSensitiveParameters.php',
        ],
    ]);
