<?php

/*
| প্রজেক্টের নিজস্ব কনফিগ। আসল মান .env ফাইল থেকে আসে — কোডে কখনো
| পাসওয়ার্ড/API key হার্ডকোড করবে না। ব্যবহার: config('wholesale.sslcommerz.store_id')
*/

return [
    'sslcommerz' => [
        'store_id' => env('SSLC_STORE_ID'),
        'store_password' => env('SSLC_STORE_PASSWORD'),
        'sandbox' => env('SSLC_SANDBOX', true),
        'success_url' => env('SSLC_SUCCESS_URL', env('APP_URL') . '/payment/success'),
        'fail_url' => env('SSLC_FAIL_URL', env('APP_URL') . '/payment/fail'),
        'cancel_url' => env('SSLC_CANCEL_URL', env('APP_URL') . '/payment/cancel'),
        'ipn_url' => env('SSLC_IPN_URL', env('APP_URL') . '/payment/ipn'),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),   // log / bulksmsbd / greenweb / sslwireless
        'api_key' => env('SMS_API_KEY'),
        'sender_id' => env('SMS_SENDER_ID'),
        'bulksmsbd_url' => env('SMS_BULKSMSBD_URL', 'http://bulksmsbd.net/api/smsapi'),
        'greenweb_url' => env('SMS_GREENWEB_URL', 'https://api.greenweb.com.bd/api.php'),
        'sslwireless_url' => env('SMS_SSLWIRELESS_URL', 'https://smsplus.sslwireless.com/api/v3/send-sms'),
    ],

    // ছবি আপলোড লিমিট (KB)। PDF: ছবি ≤ ৩ MB
    'max_image_kb' => 3072,
];
