<?php

return [
    'name' => env('APP_NAME', 'JVL Star Cable TV'),
    'phone' => env('SITE_PHONE', '0917-633-2494'),
    'address' => env('SITE_ADDRESS', 'G/F JLLJ Bldg., National Highway, Poblacion, Tacurong City, Sultan Kudarat'),
    'facebook' => env('SITE_FACEBOOK', 'https://www.facebook.com/jvlstarcabletvpage'),

    // Support hotline for calls and Viber (international format)
    'support_number' => env('SITE_SUPPORT_NUMBER', '+639176332494'),

    // Default Messenger link (can be changed in Admin → Settings)
    'messenger' => env('SITE_MESSENGER', 'https://m.me/jvlstarcabletvpage'),

    // Where new website inquiries are emailed. Comma-separate several addresses.
    'notify_email' => env('SITE_NOTIFY_EMAIL'),
];
