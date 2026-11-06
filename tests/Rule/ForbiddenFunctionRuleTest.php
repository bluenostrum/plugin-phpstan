<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\ForbiddenFunctionRule;
use Nette\Neon\Neon;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Psr\Clock\ClockInterface;

use function array_key_exists;

/** @extends RuleTestCase<ForbiddenFunctionRule> */
#[CoversClass(ForbiddenFunctionRule::class)]
final class ForbiddenFunctionRuleTest extends RuleTestCase
{
    private const array REGISTERED = [
        'bluenostrum.arrayPush.forbidden' => [
            'functions' => ['array_push'],
            'message' => 'Use of %s() is not allowed. Use $array[] = $value instead.',
        ],
        'bluenostrum.callUserFunc.forbidden' => [
            'functions' => [
                'call_user_func',
                'call_user_func_array',
                'forward_static_call',
                'forward_static_call_array',
            ],
            'message' => 'Use of %s() is not allowed. Use first-class callables instead.',
        ],
        'bluenostrum.castFunction.forbidden' => [
            'functions' => ['intval', 'floatval', 'strval', 'boolval', 'settype'],
            'message' => 'Use of %s() is not allowed. Use explicit type casting instead.',
        ],
        'bluenostrum.clock.forbidden' => [
            'functions' => [
                'time',
                'microtime',
                'date',
                'gmdate',
                'idate',
                'mktime',
                'gmmktime',
                'strtotime',
                'date_create',
                'date_create_immutable',
                'getdate',
                'localtime',
                'gettimeofday',
                'strftime',
                'gmstrftime',
            ],
            'message' => 'Use of %s() is not allowed. Inject a PSR-20 ClockInterface instead.',
            'exemptInterfaces' => [ClockInterface::class],
        ],
        'bluenostrum.compact.forbidden' => [
            'functions' => ['compact'],
            'message' => 'Use of %s() is not allowed. Use an explicit array instead.',
        ],
        'bluenostrum.debug.forbidden' => [
            'functions' => [
                'dd',
                'dump',
                'var_dump',
                'print_r',
                'var_export',
                'debug_backtrace',
                'debug_print_backtrace',
                'debug_zval_dump',
            ],
            'message' => 'Call to %s() is not allowed. Remove debug statements before committing.',
        ],
        'bluenostrum.environment.forbidden' => [
            'functions' => ['setlocale', 'error_log'],
            'message' => 'Use of %s() is not allowed.'
                . ' It reads or changes process-wide state; set it at the entry point or inject the value instead.',
        ],
        'bluenostrum.extract.forbidden' => [
            'functions' => ['extract'],
            'message' => 'Use of %s() is not allowed. Use explicit variable assignments instead.',
        ],
        'bluenostrum.funcGetArgs.forbidden' => [
            'functions' => ['func_get_args', 'func_get_arg', 'func_num_args'],
            'message' => 'Use of %s() is not allowed. Use variadic parameters instead.',
        ],
        'bluenostrum.getDefinedVars.forbidden' => [
            'functions' => ['get_defined_vars'],
            'message' => 'Use of %s() is not allowed. Use explicit variables instead.',
        ],
        'bluenostrum.gettype.forbidden' => [
            'functions' => ['gettype'],
            'message' => 'Use of %s() is not allowed. Use get_debug_type() instead.',
        ],
        'bluenostrum.infoDisclosure.forbidden' => [
            'functions' => ['phpinfo', 'highlight_file', 'show_source', 'php_uname'],
            'message' => 'Use of %s() is not allowed. It discloses information about the server or its source.',
        ],
        'bluenostrum.isNull.forbidden' => [
            'functions' => ['is_null'],
            'message' => 'Use of %s() is not allowed. Use === null instead.',
        ],
        'bluenostrum.legacyAlias.forbidden' => [
            'functions' => [
                'join',
                'chop',
                'sizeof',
                'pos',
                'key_exists',
                'strchr',
                'doubleval',
                'is_integer',
                'is_long',
                'is_double',
                'is_writeable',
                'fputs',
                'diskfreespace',
            ],
            'message' => 'Use of %s() is not allowed. It is an alias; use the canonical function instead.',
        ],
        'bluenostrum.legacyRand.forbidden' => [
            'functions' => [
                'rand',
                'mt_rand',
                'srand',
                'mt_srand',
                'lcg_value',
                'getrandmax',
                'mt_getrandmax',
                'openssl_random_pseudo_bytes',
            ],
            'message' => 'Use of %s() is not allowed. Use random_int() or random_bytes() instead.',
        ],
        'bluenostrum.libxmlDisableEntityLoader.forbidden' => [
            'functions' => ['libxml_disable_entity_loader'],
            'message' => 'Use of %s() is deprecated and has no effect since PHP 8.0. Remove the call.',
        ],
        'bluenostrum.mail.forbidden' => [
            'functions' => ['mail'],
            'message' => 'Use of %s() is not allowed. Use the Symfony Mailer component instead.',
        ],
        'bluenostrum.mysqliExecute.forbidden' => [
            'functions' => ['mysqli_execute'],
            'message' => 'Use of %s() is deprecated. Use mysqli_stmt_execute() instead.',
        ],
        'bluenostrum.noopResourceClose.forbidden' => [
            'functions' => [
                'curl_close',
                'curl_share_close',
                'xml_parser_free',
                'finfo_close',
                'imagedestroy',
                'openssl_free_key',
                'openssl_pkey_free',
                'openssl_x509_free',
            ],
            'message' => 'Use of %s() is not allowed. Remove the call and let the object be destroyed automatically.',
        ],
        'bluenostrum.output.forbidden' => [
            'functions' => ['printf', 'vprintf'],
            'message' => 'Use of %s() is not allowed. Return the string or write it to a stream instead.',
        ],
        'bluenostrum.parseUrl.forbidden' => [
            'functions' => ['parse_url'],
            'message' => 'Use of %s() is not allowed. Use the Uri extension (Uri\Rfc3986Uri) instead.',
        ],
        'bluenostrum.randomizer.forbidden' => [
            'functions' => ['shuffle', 'array_rand', 'str_shuffle'],
            'message' => 'Use of %s() is not allowed. Use Random\Randomizer instead.',
        ],
        'bluenostrum.sleep.forbidden' => [
            'functions' => ['sleep', 'usleep', 'time_nanosleep', 'time_sleep_until'],
            'message' => 'Use of %s() is not allowed.',
        ],
        'bluenostrum.socketSetTimeout.forbidden' => [
            'functions' => ['socket_set_timeout'],
            'message' => 'Use of %s() is deprecated. Use stream_set_timeout() instead.',
        ],
        'bluenostrum.triggerError.forbidden' => [
            'functions' => ['trigger_error'],
            'message' => 'Use of %s() is not allowed. Throw an exception instead.',
        ],
        'bluenostrum.uniqid.forbidden' => [
            'functions' => ['uniqid'],
            'message' => 'Use of %s() is not allowed. Use random_bytes() or a UUID instead.',
        ],
        'bluenostrum.unserialize.forbidden' => [
            'functions' => ['unserialize'],
            'message' => 'Use of %s() is not allowed. Use json_decode() instead.',
        ],
        'bluenostrum.utf8EncodeDecode.forbidden' => [
            'functions' => ['utf8_encode', 'utf8_decode'],
            'message' => 'Use of %s() is not allowed. Use mb_convert_encoding() instead.',
        ],
        'bluenostrum.weakHash.forbidden' => [
            'functions' => ['md5', 'sha1', 'md5_file', 'sha1_file', 'crc32', 'crypt'],
            'message' => 'Use of %s() is not allowed. Use hash() or password_hash() instead.',
        ],
    ];

    /** @var key-of<self::REGISTERED> */
    private string $identifier = 'bluenostrum.isNull.forbidden';

    /** @return iterable<string, array{key-of<self::REGISTERED>, non-empty-string, list<array{string, int}>}> */
    public static function fixtures(): iterable
    {
        yield 'array_push() allows normal code' => ['bluenostrum.arrayPush.forbidden', 'MatchClass.php', []];
        yield 'array_push() is reported' => [
            'bluenostrum.arrayPush.forbidden',
            'ForbiddenFunction/ArrayPushClass.php',
            [
                ['Use of array_push() is not allowed. Use $array[] = $value instead.', 12],
            ],
        ];

        yield 'call_user_func() allows normal code' => ['bluenostrum.callUserFunc.forbidden', 'MatchClass.php', []];
        yield 'call_user_func() is reported' => [
            'bluenostrum.callUserFunc.forbidden',
            'ForbiddenFunction/CallUserFuncClass.php',
            [
                ['Use of call_user_func() is not allowed. Use first-class callables instead.', 11],
                ['Use of forward_static_call() is not allowed. Use first-class callables instead.', 16],
                ['Use of forward_static_call_array() is not allowed. Use first-class callables instead.', 22],
            ],
        ];

        yield 'cast functions allow normal code' => ['bluenostrum.castFunction.forbidden', 'MatchClass.php', []];
        yield 'cast functions are reported' => [
            'bluenostrum.castFunction.forbidden',
            'ForbiddenFunction/CastFunctionClass.php',
            [
                ['Use of intval() is not allowed. Use explicit type casting instead.', 11],
                ['Use of strval() is not allowed. Use explicit type casting instead.', 16],
            ],
        ];

        yield 'clock functions allow normal code' => ['bluenostrum.clock.forbidden', 'MatchClass.php', []];
        yield 'clock functions are reported' => [
            'bluenostrum.clock.forbidden',
            'ForbiddenFunction/ClockClass.php',
            [
                ['Use of time() is not allowed. Inject a PSR-20 ClockInterface instead.', 14],
                ['Use of microtime() is not allowed. Inject a PSR-20 ClockInterface instead.', 19],
                ['Use of date() is not allowed. Inject a PSR-20 ClockInterface instead.', 24],
                ['Use of gmdate() is not allowed. Inject a PSR-20 ClockInterface instead.', 29],
                ['Use of idate() is not allowed. Inject a PSR-20 ClockInterface instead.', 34],
                ['Use of mktime() is not allowed. Inject a PSR-20 ClockInterface instead.', 39],
                ['Use of gmmktime() is not allowed. Inject a PSR-20 ClockInterface instead.', 44],
                ['Use of strtotime() is not allowed. Inject a PSR-20 ClockInterface instead.', 49],
                ['Use of date_create() is not allowed. Inject a PSR-20 ClockInterface instead.', 54],
                ['Use of date_create_immutable() is not allowed. Inject a PSR-20 ClockInterface instead.', 59],
                ['Use of getdate() is not allowed. Inject a PSR-20 ClockInterface instead.', 65],
                ['Use of localtime() is not allowed. Inject a PSR-20 ClockInterface instead.', 71],
                ['Use of gettimeofday() is not allowed. Inject a PSR-20 ClockInterface instead.', 77],
                ['Use of strftime() is not allowed. Inject a PSR-20 ClockInterface instead.', 82],
                ['Use of gmstrftime() is not allowed. Inject a PSR-20 ClockInterface instead.', 87],
            ],
        ];

        yield 'a clock implementation may call the clock functions' => [
            'bluenostrum.clock.forbidden',
            'ForbiddenFunction/ClockImplementation.php',
            [],
        ];

        yield 'a class inheriting a clock implementation may call them too' => [
            'bluenostrum.clock.forbidden',
            'ForbiddenFunction/InheritedClockImplementation.php',
            [],
        ];

        yield 'compact() allows explicit array' => ['bluenostrum.compact.forbidden', 'ExplicitArrayClass.php', []];
        yield 'compact() is reported' => [
            'bluenostrum.compact.forbidden',
            'ForbiddenFunction/CompactClass.php',
            [
                ['Use of compact() is not allowed. Use an explicit array instead.', 14],
            ],
        ];

        yield 'debug statements allow non-debug calls' => [
            'bluenostrum.debug.forbidden',
            'ForbiddenFunction/NoDebugStatementClass.php',
            [],
        ];

        yield 'debug statements are reported' => [
            'bluenostrum.debug.forbidden',
            'ForbiddenFunction/DebugStatementClass.php',
            [
                ['Call to var_dump() is not allowed. Remove debug statements before committing.', 11],
                ['Call to print_r() is not allowed. Remove debug statements before committing.', 16],
            ],
        ];

        yield 'process-wide state functions allow normal code' => [
            'bluenostrum.environment.forbidden',
            'MatchClass.php',
            [],
        ];

        yield 'process-wide state functions are reported' => [
            'bluenostrum.environment.forbidden',
            'ForbiddenFunction/EnvironmentClass.php',
            [
                [
                    'Use of setlocale() is not allowed.'
                    . ' It reads or changes process-wide state; set it at the entry point or inject the value instead.',
                    11,
                ],
                [
                    'Use of error_log() is not allowed.'
                    . ' It reads or changes process-wide state; set it at the entry point or inject the value instead.',
                    16,
                ],
            ],
        ];

        yield 'extract() allows explicit arrays' => ['bluenostrum.extract.forbidden', 'ExplicitArrayClass.php', []];
        yield 'extract() is reported' => [
            'bluenostrum.extract.forbidden',
            'ForbiddenFunction/ExtractClass.php',
            [
                ['Use of extract() is not allowed. Use explicit variable assignments instead.', 11],
            ],
        ];

        yield 'func_get_args() allows normal code' => ['bluenostrum.funcGetArgs.forbidden', 'MatchClass.php', []];
        yield 'func_get_args() is reported' => [
            'bluenostrum.funcGetArgs.forbidden',
            'ForbiddenFunction/FuncGetArgsClass.php',
            [
                ['Use of func_get_args() is not allowed. Use variadic parameters instead.', 11],
            ],
        ];

        yield 'get_defined_vars() allows normal code' => ['bluenostrum.getDefinedVars.forbidden', 'MatchClass.php', []];
        yield 'get_defined_vars() is reported' => [
            'bluenostrum.getDefinedVars.forbidden',
            'ForbiddenFunction/GetDefinedVarsClass.php',
            [['Use of get_defined_vars() is not allowed. Use explicit variables instead.', 12]],
        ];

        yield 'gettype() allows normal code' => ['bluenostrum.gettype.forbidden', 'MatchClass.php', []];
        yield 'gettype() is reported' => [
            'bluenostrum.gettype.forbidden',
            'ForbiddenFunction/GettypeClass.php',
            [['Use of gettype() is not allowed. Use get_debug_type() instead.', 11]],
        ];

        yield 'information disclosure functions allow normal code' => [
            'bluenostrum.infoDisclosure.forbidden',
            'MatchClass.php',
            [],
        ];

        yield 'information disclosure functions are reported' => [
            'bluenostrum.infoDisclosure.forbidden',
            'ForbiddenFunction/InfoDisclosureClass.php',
            [
                [
                    'Use of phpinfo() is not allowed. It discloses information about the server or its source.',
                    11,
                ],
                [
                    'Use of highlight_file() is not allowed. It discloses information about the server or its source.',
                    16,
                ],
                [
                    'Use of show_source() is not allowed. It discloses information about the server or its source.',
                    21,
                ],
                [
                    'Use of php_uname() is not allowed. It discloses information about the server or its source.',
                    26,
                ],
            ],
        ];

        yield 'is_null() allows normal code' => ['bluenostrum.isNull.forbidden', 'MatchClass.php', []];
        yield 'is_null() is reported' => [
            'bluenostrum.isNull.forbidden',
            'ForbiddenFunction/IsNullClass.php',
            [
                ['Use of is_null() is not allowed. Use === null instead.', 11],
            ],
        ];

        yield 'legacy aliases allow normal code' => ['bluenostrum.legacyAlias.forbidden', 'MatchClass.php', []];
        yield 'legacy aliases are reported' => [
            'bluenostrum.legacyAlias.forbidden',
            'ForbiddenFunction/LegacyAliasClass.php',
            [
                ['Use of join() is not allowed. It is an alias; use the canonical function instead.', 12],
                ['Use of chop() is not allowed. It is an alias; use the canonical function instead.', 17],
                ['Use of sizeof() is not allowed. It is an alias; use the canonical function instead.', 23],
                ['Use of pos() is not allowed. It is an alias; use the canonical function instead.', 29],
                ['Use of key_exists() is not allowed. It is an alias; use the canonical function instead.', 35],
                ['Use of strchr() is not allowed. It is an alias; use the canonical function instead.', 40],
                ['Use of doubleval() is not allowed. It is an alias; use the canonical function instead.', 45],
                ['Use of is_integer() is not allowed. It is an alias; use the canonical function instead.', 50],
                ['Use of is_long() is not allowed. It is an alias; use the canonical function instead.', 55],
                ['Use of is_double() is not allowed. It is an alias; use the canonical function instead.', 60],
                ['Use of is_writeable() is not allowed. It is an alias; use the canonical function instead.', 65],
                ['Use of fputs() is not allowed. It is an alias; use the canonical function instead.', 71],
                ['Use of diskfreespace() is not allowed. It is an alias; use the canonical function instead.', 76],
            ],
        ];

        yield 'legacy rand allows normal code' => ['bluenostrum.legacyRand.forbidden', 'MatchClass.php', []];
        yield 'legacy rand is reported' => [
            'bluenostrum.legacyRand.forbidden',
            'ForbiddenFunction/LegacyRandClass.php',
            [
                ['Use of rand() is not allowed. Use random_int() or random_bytes() instead.', 11],
                ['Use of mt_rand() is not allowed. Use random_int() or random_bytes() instead.', 16],
                ['Use of lcg_value() is not allowed. Use random_int() or random_bytes() instead.', 21],
                ['Use of getrandmax() is not allowed. Use random_int() or random_bytes() instead.', 26],
                ['Use of mt_getrandmax() is not allowed. Use random_int() or random_bytes() instead.', 31],
                [
                    'Use of openssl_random_pseudo_bytes() is not allowed. Use random_int() or random_bytes() instead.',
                    37,
                ],
            ],
        ];

        yield 'libxml_disable_entity_loader() allows normal code' => [
            'bluenostrum.libxmlDisableEntityLoader.forbidden',
            'MatchClass.php',
            [],
        ];

        yield 'libxml_disable_entity_loader() is reported' => [
            'bluenostrum.libxmlDisableEntityLoader.forbidden',
            'ForbiddenFunction/LibxmlDisableEntityLoaderClass.php',
            [
                [
                    'Use of libxml_disable_entity_loader() is deprecated and has no effect since PHP 8.0.'
                    . ' Remove the call.',
                    11,
                ],
            ],
        ];

        yield 'mail() allows normal code' => ['bluenostrum.mail.forbidden', 'MatchClass.php', []];
        yield 'mail() is reported' => [
            'bluenostrum.mail.forbidden',
            'ForbiddenFunction/MailClass.php',
            [['Use of mail() is not allowed. Use the Symfony Mailer component instead.', 11]],
        ];

        yield 'mysqli_execute() allows normal code' => ['bluenostrum.mysqliExecute.forbidden', 'MatchClass.php', []];
        yield 'mysqli_execute() is reported' => [
            'bluenostrum.mysqliExecute.forbidden',
            'ForbiddenFunction/MysqliExecuteClass.php',
            [['Use of mysqli_execute() is deprecated. Use mysqli_stmt_execute() instead.', 14]],
        ];

        yield 'noop resource close allows normal code' => [
            'bluenostrum.noopResourceClose.forbidden',
            'MatchClass.php',
            [],
        ];

        yield 'noop resource close is reported' => [
            'bluenostrum.noopResourceClose.forbidden',
            'ForbiddenFunction/NoopResourceCloseClass.php',
            [
                [
                    'Use of curl_close() is not allowed.'
                    . ' Remove the call and let the object be destroyed automatically.',
                    15,
                ],
                [
                    'Use of openssl_free_key() is not allowed.'
                    . ' Remove the call and let the object be destroyed automatically.',
                    20,
                ],
                [
                    'Use of openssl_pkey_free() is not allowed.'
                    . ' Remove the call and let the object be destroyed automatically.',
                    25,
                ],
                [
                    'Use of openssl_x509_free() is not allowed.'
                    . ' Remove the call and let the object be destroyed automatically.',
                    30,
                ],
            ],
        ];

        yield 'printf() allows normal code' => ['bluenostrum.output.forbidden', 'MatchClass.php', []];
        yield 'printf() and vprintf() are reported' => [
            'bluenostrum.output.forbidden',
            'ForbiddenFunction/OutputClass.php',
            [
                ['Use of printf() is not allowed. Return the string or write it to a stream instead.', 11],
                ['Use of vprintf() is not allowed. Return the string or write it to a stream instead.', 16],
            ],
        ];

        yield 'parse_url() allows normal code' => ['bluenostrum.parseUrl.forbidden', 'MatchClass.php', []];
        yield 'parse_url() is reported' => [
            'bluenostrum.parseUrl.forbidden',
            'ForbiddenFunction/ParseUrlClass.php',
            [
                ['Use of parse_url() is not allowed. Use the Uri extension (Uri\Rfc3986Uri) instead.', 11],
            ],
        ];

        yield 'shuffling functions allow normal code' => ['bluenostrum.randomizer.forbidden', 'MatchClass.php', []];
        yield 'shuffling functions are reported' => [
            'bluenostrum.randomizer.forbidden',
            'ForbiddenFunction/RandomizerClass.php',
            [
                ['Use of shuffle() is not allowed. Use Random\Randomizer instead.', 12],
                ['Use of array_rand() is not allowed. Use Random\Randomizer instead.', 18],
                ['Use of str_shuffle() is not allowed. Use Random\Randomizer instead.', 23],
            ],
        ];

        yield 'sleep() allows normal code' => ['bluenostrum.sleep.forbidden', 'MatchClass.php', []];
        yield 'sleep() is reported' => [
            'bluenostrum.sleep.forbidden',
            'ForbiddenFunction/SleepClass.php',
            [
                ['Use of sleep() is not allowed.', 11],
                ['Use of usleep() is not allowed.', 16],
            ],
        ];

        yield 'socket_set_timeout() allows normal code' => [
            'bluenostrum.socketSetTimeout.forbidden',
            'MatchClass.php',
            [],
        ];

        yield 'socket_set_timeout() is reported' => [
            'bluenostrum.socketSetTimeout.forbidden',
            'ForbiddenFunction/SocketSetTimeoutClass.php',
            [['Use of socket_set_timeout() is deprecated. Use stream_set_timeout() instead.', 12]],
        ];

        yield 'trigger_error() allows normal code' => ['bluenostrum.triggerError.forbidden', 'MatchClass.php', []];
        yield 'trigger_error() is reported' => [
            'bluenostrum.triggerError.forbidden',
            'ForbiddenFunction/TriggerErrorClass.php',
            [
                ['Use of trigger_error() is not allowed. Throw an exception instead.', 11],
            ],
        ];

        yield 'uniqid() allows normal code' => ['bluenostrum.uniqid.forbidden', 'MatchClass.php', []];
        yield 'uniqid() is reported' => [
            'bluenostrum.uniqid.forbidden',
            'ForbiddenFunction/UniqidClass.php',
            [
                ['Use of uniqid() is not allowed. Use random_bytes() or a UUID instead.', 11],
            ],
        ];

        yield 'unserialize() allows normal code' => ['bluenostrum.unserialize.forbidden', 'MatchClass.php', []];
        yield 'unserialize() is reported' => [
            'bluenostrum.unserialize.forbidden',
            'ForbiddenFunction/UnserializeClass.php',
            [
                ['Use of unserialize() is not allowed. Use json_decode() instead.', 11],
            ],
        ];

        yield 'utf8_encode() allows normal code' => ['bluenostrum.utf8EncodeDecode.forbidden', 'MatchClass.php', []];
        yield 'utf8_encode() and utf8_decode() are reported' => [
            'bluenostrum.utf8EncodeDecode.forbidden',
            'ForbiddenFunction/Utf8EncodeDecodeClass.php',
            [
                ['Use of utf8_encode() is not allowed. Use mb_convert_encoding() instead.', 11],
                ['Use of utf8_decode() is not allowed. Use mb_convert_encoding() instead.', 16],
            ],
        ];

        yield 'md5() allows normal code' => ['bluenostrum.weakHash.forbidden', 'MatchClass.php', []];
        yield 'md5() and sha1() are reported' => [
            'bluenostrum.weakHash.forbidden',
            'ForbiddenFunction/WeakHashClass.php',
            [
                ['Use of md5() is not allowed. Use hash() or password_hash() instead.', 11],
                ['Use of sha1() is not allowed. Use hash() or password_hash() instead.', 16],
                ['Use of md5_file() is not allowed. Use hash() or password_hash() instead.', 21],
                ['Use of sha1_file() is not allowed. Use hash() or password_hash() instead.', 26],
                ['Use of crc32() is not allowed. Use hash() or password_hash() instead.', 31],
                ['Use of crypt() is not allowed. Use hash() or password_hash() instead.', 36],
            ],
        ];

        yield 'a miscased call is reported by its lowercased name, a dynamic call is not' => [
            'bluenostrum.isNull.forbidden',
            'ForbiddenFunction/MiscasedAndDynamicCallClass.php',
            [['Use of is_null() is not allowed. Use === null instead.', 11]],
        ];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new ForbiddenFunctionRule(
            self::REGISTERED[$this->identifier]['functions'],
            $this->identifier,
            self::REGISTERED[$this->identifier]['message'],
            self::REGISTERED[$this->identifier]['exemptInterfaces'] ?? [],
        );
    }

    #[TestDox('extension.neon registers every forbidden function with its identifier and message')]
    public function testExtensionRegistersEveryForbiddenFunction(): void
    {
        $extension = Neon::decodeFile(__DIR__ . '/../../extension.neon');

        Assert::assertIsArray($extension);

        $services = $extension['services'] ?? null;

        Assert::assertIsArray($services);

        $registered = [];

        foreach ($services as $service) {
            Assert::assertIsArray($service);

            if (($service['class'] ?? null) !== ForbiddenFunctionRule::class) {
                continue;
            }

            Assert::assertSame(['phpstan.rules.rule'], $service['tags'] ?? null);

            $arguments = $service['arguments'] ?? null;

            Assert::assertIsArray($arguments);

            $identifier = $arguments['identifier'] ?? null;

            Assert::assertIsString($identifier);

            $registered[$identifier] = [
                'functions' => $arguments['functions'] ?? null,
                'message' => $arguments['message'] ?? null,
                ...array_key_exists('exemptInterfaces', $arguments)
                    ? ['exemptInterfaces' => $arguments['exemptInterfaces']]
                    : [],
            ];
        }

        Assert::assertSame(self::REGISTERED, $registered);
    }

    /**
     * @param key-of<self::REGISTERED> $identifier
     * @param non-empty-string         $fixture
     * @param list<array{string, int}> $expectedErrors
     */
    #[DataProvider('fixtures')]
    #[TestDox('$_dataName')]
    public function testReportsTheRegisteredFunctions(string $identifier, string $fixture, array $expectedErrors): void
    {
        $this->identifier = $identifier;

        $file = __DIR__ . '/Fixture/' . $fixture;

        $this->analyse([$file], $expectedErrors);

        foreach ($this->gatherAnalyserErrors([$file]) as $error) {
            Assert::assertSame($identifier, $error->getIdentifier());
        }
    }
}
