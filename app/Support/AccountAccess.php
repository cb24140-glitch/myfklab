<?php

namespace App\Support;

use App\Models\User;

/**
 * Whether an account may hold a session: it must be Approved and carry one of the three approved
 * roles. Sign-in and every later request apply the same rule.
 */
final class AccountAccess
{
    public static function allows(User $user): bool
    {
        return $user->account_status === User::STATUS_APPROVED && self::hasKnownRole($user);
    }

    public static function hasKnownRole(User $user): bool
    {
        return in_array($user->role, User::ROLES, true);
    }
}
