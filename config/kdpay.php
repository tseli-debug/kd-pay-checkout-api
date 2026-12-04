<?php

return [
    'checkout_url' => env('KD_PAY_CHECKOUT_URL', env('APP_URL', 'http://localhost')),
    'token_lifetime_minutes' => 60,
    'admin_setup_key' => env('KD_PAY_ADMIN_SETUP_KEY'),
    'currency' => 'LSL',
    'supported_currencies' => ['LSL', 'KES', 'ZAR', 'BWP', 'USD'],
    'merchant_account_countries' => [
        'LS' => ['name' => 'Lesotho', 'currency' => 'LSL', 'providers' => ['mpesa']],
        'KE' => ['name' => 'Kenya', 'currency' => 'KES', 'providers' => ['airtel_money']],
        'ZA' => ['name' => 'South Africa', 'currency' => 'ZAR', 'providers' => ['mtn_momo']],
        'BW' => ['name' => 'Botswana', 'currency' => 'BWP', 'providers' => ['orange_money']],
    ],
    'mobile_money_countries' => [
        ['code' => 'LS', 'name' => 'Lesotho'],
        ['code' => 'KE', 'name' => 'Kenya'],
        ['code' => 'ZA', 'name' => 'South Africa'],
        ['code' => 'BW', 'name' => 'Botswana'],
    ],
    'mpesa' => [
        'enabled' => env('MPESA_ENABLED', false),
        'environment' => env('MPESA_ENVIRONMENT', 'sandbox'),
        'api_key' => env('MPESA_API_KEY'),
        'public_key' => env('MPESA_PUBLIC_KEY'),
        'service_provider_code' => env('MPESA_SERVICE_PROVIDER_CODE'),
        'callback_url' => env('MPESA_CALLBACK_URL'),
        'callback_token' => env('MPESA_CALLBACK_TOKEN'),
    ],
    'paypal' => [
        'enabled' => env('PAYPAL_ENABLED', env('PAYMENT_PROVIDER') === 'paypal'),
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
    ],
    'providers' => [
        'mpesa' => [
            'name' => 'M-Pesa',
            'enabled' => env('MPESA_ENABLED', false),
            'type' => 'mobile_money',
            'country' => [
                'code' => 'LS',
                'name' => 'Lesotho',
            ],
        ],
        'airtel_money' => [
            'name' => 'Airtel Money',
            'enabled' => false,
            'type' => 'mobile_money',
            'country' => [
                'code' => 'KE',
                'name' => 'Kenya',
            ],
        ],
        'mtn_momo' => [
            'name' => 'MTN MoMo',
            'enabled' => false,
            'type' => 'mobile_money',
            'country' => [
                'code' => 'ZA',
                'name' => 'South Africa',
            ],
        ],
        'orange_money' => [
            'name' => 'Orange Money',
            'enabled' => false,
            'type' => 'mobile_money',
            'country' => [
                'code' => 'BW',
                'name' => 'Botswana',
            ],
        ],
        'paypal' => [
            'name' => 'PayPal',
            'enabled' => env('PAYPAL_ENABLED', env('PAYMENT_PROVIDER') === 'paypal'),
            'type' => 'online',
        ],
        'ecocash' => [
            'name' => 'EcoCash',
            'enabled' => false,
            'type' => 'mobile_money',
            'country' => [
                'code' => 'ZW',
                'name' => 'Zimbabwe',
            ],
        ],
    ],
];
