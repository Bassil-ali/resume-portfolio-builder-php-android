<?php

return [

    /*
    |--------------------------------------------------------------------------
    | NativePHP for Mobile configuration
    |--------------------------------------------------------------------------
    |
    | Identity for the Android (and iOS) build produced by NativePHP.
    | The app id must use only lowercase letters, numbers and periods.
    | Run `php artisan native:install` in a full Laravel checkout to
    | generate the native project files; no Android build is committed
    | to this repository.
    |
    */

    'app_id' => env('NATIVEPHP_APP_ID', 'com.bassilali.resumeportfoliobuilder'),

    'app_name' => env('APP_NAME', 'Resume & Portfolio Builder'),

    'app_version' => env('NATIVEPHP_APP_VERSION', '1.0.0'),

    'app_version_code' => (int) env('NATIVEPHP_APP_VERSION_CODE', 1),

    'deep_link_scheme' => env('NATIVEPHP_DEEP_LINK_SCHEME', 'resumeportfoliobuilder'),

];
