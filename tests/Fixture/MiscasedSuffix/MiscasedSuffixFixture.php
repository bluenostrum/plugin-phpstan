<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\MiscasedSuffix;

// POSITIVE: each forbidden suffix, miscased — flagged
final class CreateUserHANDLER
{
}

final class CreateUserCOMMAND
{
}

final class FindUserquery
{
}

final class UserCreatedMeSsAgE
{
}

final class UserCreatedEVENT
{
}

final class SendWelcomeEmailEventhandler
{
}

final class UserListRESULT
{
}

final class UserNotFoundexception
{
}

// NEGATIVE: miscased suffix that is not at the end — NOT flagged
final class HANDLERRegistry
{
}

// NEGATIVE: interface carrying a miscased suffix — NOT flagged
interface PaymentHANDLER
{
}
