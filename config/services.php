<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'whatsapp' => [
        'provider' => env('WHATSAPP_PROVIDER', 'meta'),
        'token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v19.0'),
        'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en'),
        'msg91_integrated_number' => env('WHATSAPP_INTEGRATED_NUMBER'),
        'msg91_namespace' => env('WHATSAPP_TEMPLATE_NAMESPACE'),
        'verify_ssl' => env('WHATSAPP_VERIFY_SSL', true),
    ],

    'msg91' => [
        'authkey' => env('MSG91_AUTH_KEY'),
        'flow_id' => env('MSG91_FLOW_ID'),
        'sender_id' => env('MSG91_SENDER_ID'),
        'route' => env('MSG91_ROUTE', '1'),
        'short_url' => env('MSG91_SHORT_URL', '0'),
        'verify_ssl' => env('MSG91_VERIFY_SSL', true),
    ],

];
