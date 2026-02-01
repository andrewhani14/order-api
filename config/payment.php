<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Payment Gateway Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for various payment gateways. These values can be
    | overridden in your .env file.
    |
    */

    'credit_card' => [
        'api_key' => env('CREDIT_CARD_API_KEY', ''),
        'api_secret' => env('CREDIT_CARD_API_SECRET', ''),
    ],

    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID', ''),
        'client_secret' => env('PAYPAL_CLIENT_SECRET', ''),
    ],

];
