<?php

return [

    'terms_version' => env('LEGAL_TERMS_VERSION', '2026-12-11'),

    'terms_url' => env('LEGAL_TERMS_URL', '/terms'),

    'privacy_url' => env('LEGAL_PRIVACY_URL', '/privacy'),

    'contact_email' => env('CONTACT_EMAIL'),

    'password_setup_expire_minutes' => (int) env('PASSWORD_SETUP_EXPIRE_MINUTES', 10080),

];
