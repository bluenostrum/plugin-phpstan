<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Security;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ConstFetch;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\Type;

use function in_array;
use function sprintf;

/**
 * Recognises the options that switch TLS certificate verification, and the
 * values that turn it off, for the rules reporting them.
 *
 * An option is named by a constant string (`verify_peer`, `verify_peer_name`
 * and `verify_host` of stream contexts and Symfony's HttpClient, `verify` of
 * Guzzle) or by a cURL constant (`CURLOPT_SSL_VERIFYPEER`,
 * `CURLOPT_SSL_VERIFYHOST` and their `CURLOPT_PROXY_` counterparts), matched
 * by its last name segment since a namespaced file may leave it unqualified.
 * A value turns verification off when it is a constant that converts to
 * `false`: `false`, `0`, `''` or `null`. Anything PHPStan cannot resolve is
 * given the benefit of the doubt.
 */
final readonly class TlsVerification
{
    public const string IDENTIFIER = 'bluenostrum.security.tlsVerification';

    private const array STRING_OPTIONS = ['verify_peer', 'verify_peer_name', 'verify_host', 'verify'];

    private const array CURL_OPTIONS = [
        'CURLOPT_SSL_VERIFYPEER',
        'CURLOPT_SSL_VERIFYHOST',
        'CURLOPT_PROXY_SSL_VERIFYPEER',
        'CURLOPT_PROXY_SSL_VERIFYHOST',
    ];

    public function error(string $option, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf(
            'TLS certificate verification is switched off by %s. Trust the server certificate'
            . ' through the CA bundle instead.',
            $option,
        ))->identifier(self::IDENTIFIER)->line($line)->build();
    }

    public function isDisabled(Type $value): bool
    {
        return $value->toBoolean()->isFalse()->yes();
    }

    /** The name of the TLS verification option `$expression` stands for, or null when it names another. */
    public function optionName(Expr $expression, Scope $scope): string|null
    {
        if ($expression instanceof ConstFetch) {
            $name = $expression->name->getLast();

            return in_array($name, self::CURL_OPTIONS, true) ? $name : null;
        }

        foreach ($scope->getType($expression)->getConstantStrings() as $constantString) {
            $name = $this->stringOption($constantString);

            if ($name !== null) {
                return $name;
            }
        }

        return null;
    }

    private function stringOption(ConstantStringType $constantString): string|null
    {
        $value = $constantString->getValue();

        return in_array($value, self::STRING_OPTIONS, true) ? $value : null;
    }
}
