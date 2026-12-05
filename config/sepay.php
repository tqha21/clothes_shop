<?php

return [
    'bank_code' => env('BANK_CODE', 'TCB'),
    'bank_name' => env('BANK_NAME', 'Techcombank (TCB)'),
    'account_number' => env('BANK_ACCOUNT_NUMBER', '202108059999'),
    'account_name' => env('BANK_ACCOUNT_NAME', 'TA QUANG HA'),
    'webhook_token' => env('SEPAY_WEBHOOK_TOKEN', ''),
    'order_prefix' => env('SEPAY_ORDER_PREFIX', 'HTD'),
];
