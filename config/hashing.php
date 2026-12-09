<?php

// Only the bcrypt options differ from Laravel's defaults; the rest of the hashing configuration
// comes from the framework. Laravel merges this file one key deep, so the whole bcrypt block is restated.

return [

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),
        'verify' => env('HASH_VERIFY', true),

        // Hashing a value longer than bcrypt's 72-byte input throws instead of silently truncating it
        // (see App\Support\PasswordLimit). Fixed here rather than read from .env so it cannot be switched off.
        'limit' => 72,
    ],

];
