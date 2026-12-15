<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Product feature flags
    |--------------------------------------------------------------------------
    |
    | Public pricing can show a launch placeholder without removing the
    | existing checkout code. Set PASS_CHECKOUT_ENABLED=false to disable
    | starting a checkout from the public pricing page.
    |
    */

    'pass_checkout' => (bool) env('PASS_CHECKOUT_ENABLED', true),

];
