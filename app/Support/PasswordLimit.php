<?php

namespace App\Support;

/**
 * bcrypt reads only the first 72 bytes of a password and ignores the rest, so a longer password
 * would be stored weaker than the person typed it, and any value sharing those 72 bytes would sign
 * in. Registration rejects longer passwords, sign-in treats them as wrong, and config/hashing.php
 * makes hashing throw rather than truncate. Bytes, not characters: accented letters, symbols and
 * emoji take several bytes each.
 */
final class PasswordLimit
{
    public const BYTES = 72;

    public static function exceeded(mixed $value): bool
    {
        return is_string($value) && strlen($value) > self::BYTES;
    }
}
