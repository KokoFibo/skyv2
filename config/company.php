<?php

return [
    'name' => env('COMPANY_NAME', 'Blue Sky Creation'),
    'email' => env('COMPANY_EMAIL', 'hello@blueskycreation.id'),
    'cc' => env('COMPANY_CC', 'info.blueskycreation@gmail.com'),
    'website' => env('COMPANY_WEBSITE', 'www.blueskycreation.id'),
    'phone' => env('COMPANY_PHONE', '087 780 620 632'),
    'address' => env('COMPANY_ADDRESS', ''),
    'bank' => [
        'holder' => env('COMPANY_BANK_HOLDER', 'Tiffany Mareta'),
        'name' => env('COMPANY_BANK_NAME', 'BCA (Bank Central Asia)'),
        'account' => env('COMPANY_BANK_ACCOUNT', '6600 356 117'),
    ],
    'currency' => env('COMPANY_CURRENCY', 'IDR'),

    // PDF rendering (Browsershot needs Node + Chrome/Chromium on the server)
    'pdf' => [
        'node' => env('BROWSERSHOT_NODE'),
        'npm' => env('BROWSERSHOT_NPM'),
        'chrome' => env('BROWSERSHOT_CHROME'),
        'no_sandbox' => (bool) env('BROWSERSHOT_NO_SANDBOX', false),
    ],
];
