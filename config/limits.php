<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Rate limits
    |--------------------------------------------------------------------------
    |
    | Only the sign-in surfaces, two-factor and passkey ceremonies, and the
    | payment webhook are limited. Values are attempts per window; the window
    | is in seconds. Nigerian mobile and campus traffic often shares one IP,
    | so per-IP limits stay generous while per-account limits are strict.
    |
    */

    'login' => [
        'attempts' => (int) env('LIMIT_LOGIN_ATTEMPTS', 5),
        'decay' => 60,
    ],

    'login_ip' => [
        'attempts' => (int) env('LIMIT_LOGIN_IP_ATTEMPTS', 30),
        'decay' => 600,
    ],

    'login_email' => [
        'attempts' => (int) env('LIMIT_LOGIN_EMAIL_ATTEMPTS', 10),
        'decay' => 3600,
    ],

    'register' => [
        'attempts' => (int) env('LIMIT_REGISTER_ATTEMPTS', 5),
        'decay' => 3600,
    ],

    'forgot_ip' => [
        'attempts' => (int) env('LIMIT_FORGOT_IP_ATTEMPTS', 5),
        'decay' => 60,
    ],

    'forgot_email' => [
        'attempts' => (int) env('LIMIT_FORGOT_EMAIL_ATTEMPTS', 3),
        'decay' => 3600,
    ],

    'otp_send' => [
        'attempts' => (int) env('LIMIT_OTP_SEND_ATTEMPTS', 10),
        'decay' => 3600,
    ],

    'otp_verify' => [
        'attempts' => (int) env('LIMIT_OTP_VERIFY_ATTEMPTS', 10),
        'decay' => 600,
    ],

    'webhooks' => [
        'attempts' => (int) env('LIMIT_WEBHOOK_ATTEMPTS', 120),
        'decay' => 60,
    ],

    'two_factor' => [
        'attempts' => (int) env('LIMIT_TWO_FACTOR_ATTEMPTS', 5),
        'decay' => 60,
    ],

    'passkeys' => [
        'attempts' => (int) env('LIMIT_PASSKEYS_ATTEMPTS', 20),
        'decay' => 60,
    ],

    'google_redirect' => [
        'attempts' => (int) env('LIMIT_GOOGLE_REDIRECT_ATTEMPTS', 20),
        'decay' => 60,
    ],

    'google_callback' => [
        'attempts' => (int) env('LIMIT_GOOGLE_CALLBACK_ATTEMPTS', 20),
        'decay' => 60,
    ],

];
