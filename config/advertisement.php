<?php

return [
    'meta' => [
        'access_token' => env('META_ADS_ACCESS_TOKEN'),
        'ad_account_id' => env('META_ADS_ACCOUNT_ID'),
        'api_version' => env('META_ADS_API_VERSION', 'v19.0'),
        'verify_ssl' => env('META_ADS_VERIFY_SSL', true),
    ],

    'google' => [
        'developer_token' => env('GOOGLE_ADS_DEVELOPER_TOKEN'),
        'client_id' => env('GOOGLE_ADS_CLIENT_ID'),
        'client_secret' => env('GOOGLE_ADS_CLIENT_SECRET'),
        'refresh_token' => env('GOOGLE_ADS_REFRESH_TOKEN'),
        'customer_id' => env('GOOGLE_ADS_CUSTOMER_ID'),
        'login_customer_id' => env('GOOGLE_ADS_LOGIN_CUSTOMER_ID'),
        'api_version' => env('GOOGLE_ADS_API_VERSION', 'v22'),
        'verify_ssl' => env('GOOGLE_ADS_VERIFY_SSL', true),
    ],
];
