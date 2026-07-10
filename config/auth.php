<?php

/**
 * Multi-guard authentication configuration.
 *
 * Three completely isolated portals, each backed by its own Eloquent model,
 * session driver, and password-reset broker:
 *
 *   user    → App\Models\User     → /user/*
 *   staff   → App\Models\Staff    → /staff/*
 *   control → App\Models\Control  → /control/*
 *
 * No guard can accidentally resolve another guard's session because every
 * middleware and controller call explicitly names its guard:
 *   auth('user')->user() / Auth::guard('staff')->check() / etc.
 */
return [

    'defaults' => [
        'guard'     => env('AUTH_GUARD', 'user'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    'guards' => [
        'user' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],
        'staff' => [
            'driver'   => 'session',
            'provider' => 'staffs',
        ],
        'control' => [
            'driver'   => 'session',
            'provider' => 'controls',
        ],
        'api' => [
            'driver'   => 'token',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model'  => App\Models\User::class,
        ],
        'staffs' => [
            'driver' => 'eloquent',
            'model'  => App\Models\Staff::class,
        ],
        'controls' => [
            'driver' => 'eloquent',
            'model'  => App\Models\Control::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table'    => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire'   => 60,
            'throttle' => 60,
        ],
        'staffs' => [
            'provider' => 'staffs',
            'table'    => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire'   => 60,
            'throttle' => 60,
        ],
        'controls' => [
            'provider' => 'controls',
            'table'    => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire'   => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),
];
