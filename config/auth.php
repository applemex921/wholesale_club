<?php

/*
| লগইন কনফিগ। এই প্রজেক্টে সবাই (অ্যাডমিন, শপ ম্যানেজার, দোকানদার) একটাই `users` টেবিলে,
| তাই একটাই guard (web)। কে কোন প্যানেলে ঢুকবে তা users.role + RoleMiddleware ঠিক করে।
| আলাদা admin guard বা Admin মডেল রাখবে না।
*/

use App\Models\User;

return [
    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),
];
